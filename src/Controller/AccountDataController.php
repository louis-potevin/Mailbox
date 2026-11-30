<?php

declare(strict_types=1);

namespace App\Controller;

use App\Contacts\VCard;
use App\Entity\Contact;
use App\Mail\MailboxExporter;
use App\Mail\MailboxSession;
use App\Repository\AccountDeletionRepository;
use App\Repository\ContactRepository;
use App\Security\MailUser;
use App\Security\PasswordCheck;
use App\Security\RequiresSudo;
use App\Security\WebSessionListener;
use App\Server\AccountCloser;
use App\Server\AgentException;
use App\Server\AuditLog;
use App\Server\MailServerAgent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

use function Symfony\Component\Translation\t;

/**
 * Taking one's data away, and leaving.
 */
final class AccountDataController extends AbstractController
{
    public function __construct(
        private readonly AccountCloser $closer,
        private readonly MailServerAgent $agent,
    ) {
    }

    #[Route('/settings/data', name: 'app_settings_data', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('settings/data.html.twig', ['section' => 'data', 'agent' => $this->agent->isConfigured(), 'delay' => $this->closer->delay()]);
    }

    #[Route('/settings/data/export', name: 'app_data_export', methods: ['GET'])]
    #[RequiresSudo]
    public function export(MailboxExporter $exporter, MailboxSession $mailbox, Request $request, #[CurrentUser] MailUser $user, #[Target('export')] RateLimiterFactoryInterface $limiter): Response
    {
        if (!$limiter->create($user->getAddress())->consume()->isAccepted()) {
            $this->addFlash('error', 'You can export your data three times a day.');

            return $this->redirectToRoute('app_settings_data');
        }
        // Opened now: once the download has started, an error cannot be shown.
        $mailbox->client();
        $request->getSession()->save();

        return new StreamedResponse($exporter->write(...), 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="mailbox-'.date('Y-m-d').'.zip"',
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    #[Route('/settings/data/delete', name: 'app_account_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function delete(Request $request, #[CurrentUser] MailUser $user, PasswordCheck $check, Security $security, AuditLog $audit): RedirectResponse
    {
        $p = $request->getPayload();
        try {
            if ($user->isAdmin()) {
                throw new \InvalidArgumentException('This account administers the service. Remove it from the administrators first.');
            }
            if (mb_strtolower(trim($p->getString('confirm'))) !== mb_strtolower($user->getAddress())) {
                throw new \InvalidArgumentException('Type your address to confirm the deletion.');
            }
            if (!$check->isCorrect($request, $user->getAddress(), $p->getString('password'))) {
                throw new \InvalidArgumentException('Your password is not correct.');
            }
            $session = $request->getSession()->get(WebSessionListener::KEY);
            $audit->record('account.delete_request', $user->getAddress());
            if (null !== $this->closer->request($user->getAddress(), \is_string($session) ? $session : null)) {
                return $this->redirectToRoute('app_account_pending', status: Response::HTTP_SEE_OTHER);
            }
            $security->logout(false);

            return $this->redirectToRoute('app_login', status: Response::HTTP_SEE_OTHER);
        } catch (\InvalidArgumentException|AgentException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('app_settings_data', status: Response::HTTP_SEE_OTHER);
        }
    }

    #[Route('/account/pending', name: 'app_account_pending', methods: ['GET'])]
    public function pending(#[CurrentUser] MailUser $user, AccountDeletionRepository $deletions): Response
    {
        $deletion = $deletions->forOwner($user->getAddress());

        return null === $deletion ? $this->redirectToRoute('app_mailbox') : $this->render('security/pending.html.twig', ['deletion' => $deletion]);
    }

    #[Route('/account/keep', name: 'app_account_keep', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function keep(#[CurrentUser] MailUser $user, AuditLog $audit): RedirectResponse
    {
        $this->closer->cancel($user->getAddress());
        $audit->record('account.delete_cancel', $user->getAddress());
        $this->addFlash('saved', 'Your account is kept');

        return $this->redirectToRoute('app_mailbox', status: Response::HTTP_SEE_OTHER);
    }

    // ---- Contacts ------------------------------------------------------------------

    #[Route('/contacts/export', name: 'app_contacts_export', methods: ['GET'])]
    public function exportContacts(#[CurrentUser] MailUser $user, ContactRepository $contacts): Response
    {
        return new Response(VCard::write($contacts->forOwner($user->getAddress())), 200, [
            'Content-Type' => 'text/vcard; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="contacts.vcf"',
        ]);
    }

    #[Route('/contacts/import', name: 'app_contacts_import', methods: ['POST'])]
    #[IsCsrfTokenValid('contacts')]
    public function importContacts(Request $request, #[CurrentUser] MailUser $user, ContactRepository $contacts): RedirectResponse
    {
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile || !$file->isValid() || $file->getSize() > 5 * 1024 * 1024) {
            $this->addFlash('error', 'Choose a vCard file (.vcf) of 5 MB at most.');

            return $this->redirectToRoute('app_contacts', status: Response::HTTP_SEE_OTHER);
        }
        $known = [];
        foreach ($contacts->forOwner($user->getAddress()) as $contact) {
            $known[$contact->address] = true;
        }
        $new = [];
        foreach (\array_slice(VCard::read($file->getContent()), 0, 5000) as $card) {
            if (!isset($known[$card['address']])) {
                $known[$card['address']] = true;
                $contact = new Contact($user->getAddress(), $card['address'], $card['name']);
                $contact->organization = $card['organization'];
                $contact->phone = $card['phone'];
                $contact->notes = $card['notes'];
                $new[] = $contact;
            }
        }
        $contacts->saveAll($new);
        $this->addFlash('saved', t('{n, plural, =0 {No new contact in this file} one {# contact imported} other {# contacts imported}}', ['n' => \count($new)]));

        return $this->redirectToRoute('app_contacts', status: Response::HTTP_SEE_OTHER);
    }
}
