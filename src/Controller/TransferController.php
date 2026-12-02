<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\Plans;
use App\Entity\ConnectedAccount;
use App\Entity\TransferJob;
use App\Http\Input;
use App\Mail\ImapConnector;
use App\Mail\MailboxReader;
use App\Mail\Snoozer;
use App\Repository\ConnectedAccountRepository;
use App\Repository\TransferJobRepository;
use App\Security\AccountKeys;
use App\Security\Credentials;
use App\Security\MailUser;
use App\Security\RequiresSudo;
use App\Server\AgentException;
use App\Server\SecurityNotifier;
use App\Space\ServerFinder;
use App\Transfer\Transfers;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Settings › Transfer: bring another mailbox here. */
#[Route('/settings/transfer')]
final class TransferController extends AbstractController
{
    public function __construct(
        private readonly TransferJobRepository $jobs,
        private readonly ConnectedAccountRepository $accounts,
        private readonly Transfers $transfers,
        private readonly Plans $plans,
        private readonly MailboxReader $reader,
    ) {
    }

    #[Route('', name: 'app_settings_transfer', methods: ['GET'])]
    public function index(#[CurrentUser] MailUser $user): Response
    {
        return $this->render('settings/transfer.html.twig', $this->view($user));
    }

    /** Only the progress, refreshed while something moves. */
    #[Route('/progress', name: 'app_transfer_progress', methods: ['GET'])]
    public function progress(#[CurrentUser] MailUser $user): Response
    {
        return $this->render('settings/_transfers.html.twig', $this->view($user));
    }

    #[Route('/new', name: 'app_transfer_new', methods: ['GET', 'POST'])]
    #[RequiresSudo]
    public function create(Request $request, #[CurrentUser] MailUser $user, ServerFinder $finder, ImapConnector $imap, AccountKeys $keys, Credentials $credentials, SecurityNotifier $notifier, ValidatorInterface $validator, #[Target('connect')] RateLimiterFactoryInterface $limiter): Response
    {
        if (!$this->transfers->isAvailable()) {
            return $this->redirectToRoute('app_settings_transfer');
        }
        $owner = $user->getAddress();
        $source = $this->accounts->own($owner, $request->query->getString('from'));
        $known = null !== $source;
        $error = $note = null;
        if (null === $source) {
            $source = new ConnectedAccount($owner);
            $source->mode = ConnectedAccount::SOURCE;
            $address = mb_strtolower(trim($request->query->getString('address')));
            if ('' !== $address) {
                $found = $finder->find($address);
                $source->address = $source->username = $address;
                [$source->imapHost, $source->imapPort, $note] = [$found['imapHost'], $found['imapPort'], $found['note']];
            }
        }
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            if (!$this->isCsrfTokenValid('settings', $p->getString('_token'))) {
                throw new NotFoundHttpException();
            }
            try {
                if ($known) {
                    $password = $keys->unseal($credentials->key($request, $owner), $source->secret) ?? throw new \InvalidArgumentException('Enter the password of this mailbox.');
                } else {
                    MailboxesController::servers($request, $source);
                    $password = $p->getString('password');
                    MailboxesController::check($validator, $source, $password);
                }
                if ($source->address === $owner) {
                    throw new \InvalidArgumentException('This is your own mailbox.');
                }
                MailboxesController::tryConnection($imap, $limiter, $source, $password);
                $continuous = $p->getBoolean('continuous') && $this->transfers->canAdd($owner);
                $months = Input::int($p, 'months');
                $since = $months > 0 ? new \DateTimeImmutable('today -'.min($months, 240).' months') : null;
                if (!$known) {
                    $old = $this->accounts->findOneBy(['owner' => $owner, 'address' => $source->address, 'mode' => ConnectedAccount::SOURCE]);
                    if (null !== $old) {
                        foreach (['username', 'imapHost', 'imapPort'] as $property) {
                            $old->{$property} = $source->{$property};
                        }
                        $source = $old;
                    }
                    $source->smtpHost = '';
                    $this->accounts->save($source);
                }
                $this->transfers->start($owner, $source, $password, $continuous, $since, $p->getBoolean('label'), $this->inbox($p->getString('inbox'), $source->address));
                $notifier->alert($owner, 'Transfer started', 'A transfer of {address} into your mailbox was started.', ['address' => $source->address]);

                return $this->redirectToRoute('app_settings_transfer', status: Response::HTTP_SEE_OTHER);
            } catch (\InvalidArgumentException|AgentException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('settings/transfer_form.html.twig', ['section' => 'transfer', 'account' => $source, 'known' => $known, 'error' => $error, 'note' => $note, 'continuous' => $this->transfers->canAdd($owner), 'allowed' => $this->plans->transfers($owner), 'folders' => $this->reader->folders()], new Response(status: null === $error ? 200 : 422));
    }

    #[Route('/{id}/{do}', name: 'app_transfer_do', requirements: ['id' => '[0-9a-f]{24}', 'do' => 'pause|resume|stop|remove'], methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function act(string $id, string $do, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $job = $this->jobs->find($id);
        if (null === $job || $job->owner !== mb_strtolower($user->getAddress())) {
            throw new NotFoundHttpException();
        }
        match ($do) {
            'pause' => $this->transfers->pause($job),
            'resume' => $this->transfers->resume($job),
            'stop' => $this->transfers->end($job, TransferJob::DONE),
            default => $this->transfers->remove($job),
        };

        return $this->redirectToRoute('app_settings_transfer', status: Response::HTTP_SEE_OTHER);
    }

    /** Where the other inbox arrives: Inbox, a folder named after the address, or one of the user's folders. */
    private function inbox(string $choice, string $address): string
    {
        if ('@address' === $choice) {
            // The server keeps dots for itself: "anna@mail.example" becomes "anna@mail·example".
            $name = trim(str_replace(['/', '*', '%', "\0", '.'], ['-', '-', '-', '', '·'], $address));

            return '' === $name ? 'INBOX' : mb_convert_encoding($name, 'UTF7-IMAP', 'UTF-8');
        }
        foreach ($this->reader->folders() as $folder) {
            if ($folder->path === $choice && null === $folder->specialUse && !$folder->isInbox() && Snoozer::FOLDER !== $folder->path) {
                return $folder->path;
            }
        }

        return 'INBOX';
    }

    /**
     * @return array<string, mixed>
     */
    private function view(MailUser $user): array
    {
        return [
            'section' => 'transfer',
            'available' => $this->transfers->isAvailable(),
            'jobs' => $this->jobs->forOwner($user->getAddress()),
            'spaces' => $this->accounts->spaces($user->getAddress()),
        ];
    }
}
