<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\Plans;
use App\Entity\ConnectedAccount;
use App\Entity\UserSettings;
use App\Http\Input;
use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use App\Mail\ImapConnector;
use App\Repository\ConnectedAccountRepository;
use App\Repository\UserSettingsRepository;
use App\Security\AccountKeys;
use App\Security\Credentials;
use App\Security\MailUser;
use App\Security\RequiresSudo;
use App\Server\AccountData;
use App\Server\SecurityNotifier;
use App\Space\ServerFinder;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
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

use function Symfony\Component\Translation\t;

/** Settings › Mailboxes: the other mailboxes, each in its own space. */
#[Route('/settings/mailboxes')]
final class MailboxesController extends AbstractController
{
    public function __construct(
        private readonly ConnectedAccountRepository $accounts,
        private readonly ImapConnector $imap,
        private readonly AccountKeys $keys,
        private readonly Credentials $credentials,
        private readonly Plans $plans,
        private readonly AccountData $data,
        private readonly UserSettingsRepository $settings,
        private readonly SecurityNotifier $notifier,
        private readonly ValidatorInterface $validator,
        #[Target('connect')] private readonly RateLimiterFactoryInterface $limiter,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('', name: 'app_settings_mailboxes', methods: ['GET'])]
    public function index(#[CurrentUser] MailUser $user): Response
    {
        $spaces = $this->accounts->spaces($user->getAddress());

        return $this->render('settings/mailboxes.html.twig', [
            'section' => 'mailboxes',
            'spaces' => $spaces,
            'domains' => $this->domains($user->getAddress()),
            'allowed' => $this->plans->spaces($user->getAddress()),
            'plans_enabled' => $this->plans->enabled(),
            'open' => array_map(fn (ConnectedAccount $a): bool => $this->plans->allowsSpace($user->getAddress(), $a), $spaces),
        ]);
    }

    /** Fields for a new mailbox; ?address= fills in its servers. */
    #[Route('/new', name: 'app_settings_mailboxes_new', methods: ['GET', 'POST'], priority: 1)]
    #[RequiresSudo]
    public function create(Request $request, #[CurrentUser] MailUser $user, ServerFinder $finder): Response
    {
        $owner = $user->getAddress();
        if (\count($this->accounts->spaces($owner)) >= $this->plans->spaces($owner)) {
            return $this->redirectToRoute('app_settings_mailboxes');
        }
        $account = new ConnectedAccount($owner);
        $account->hue = (3 + 5 * \count($this->accounts->spaces($owner))) % 12;
        $q = $request->query;
        $address = self::address($q->getString('local'), $q->getString('domain'), $q->getString('other')) ?? mb_strtolower(trim($q->getString('address')));
        $account->label = mb_substr(trim($q->getString('label')), 0, 40);
        $note = null;
        if ('' !== $address && $request->isMethod('GET')) {
            $found = $finder->find($address);
            $account->address = $account->username = $address;
            [$account->imapHost, $account->imapPort, $account->smtpHost, $account->smtpPort, $note] = [$found['imapHost'], $found['imapPort'], $found['smtpHost'], $found['smtpPort'], $found['note']];
        }

        return $this->form($request, $account, $note, true);
    }

    /**
     * An address from its name and a domain picked in the list, or typed
     * under "Other domain". A whole address typed in the name is kept.
     */
    public static function address(string $local, string $domain, string $other): ?string
    {
        $local = mb_strtolower(trim($local));
        if ('' === $local) {
            return null;
        }
        if (str_contains($local, '@')) {
            return $local;
        }
        $domain = mb_strtolower(ltrim(trim('' === $domain ? $other : $domain), '@'));

        return '' === $domain ? $local : $local.'@'.$domain;
    }

    /**
     * The domains offered when adding a mailbox: this service's, those of the
     * mailboxes already connected (domains the person added), then the
     * common providers.
     *
     * @return list<string>
     */
    private function domains(string $owner): array
    {
        $own = array_map(static fn (ConnectedAccount $a): string => mb_strtolower(substr($a->address, (int) strrpos($a->address, '@') + 1)), $this->accounts->forOwner($owner));

        return array_values(array_unique(array_filter([$this->domain, ...$own, ...ServerFinder::SUGGESTED])));
    }

    #[Route('/{id}', name: 'app_settings_mailboxes_edit', requirements: ['id' => '[0-9a-f]{16}'], methods: ['GET', 'POST'])]
    #[RequiresSudo]
    public function edit(string $id, Request $request, #[CurrentUser] MailUser $user): Response
    {
        return $this->form($request, $this->own($user, $id), null, false);
    }

    #[Route('/{id}/remove', name: 'app_settings_mailboxes_remove', requirements: ['id' => '[0-9a-f]{16}'], methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function remove(string $id, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $account = $this->own($user, $id);
        $this->data->eraseSpace($account);
        $this->addFlash('done', t('{name} is no longer connected. Its messages stay at its provider.', ['name' => $account->title()]));

        return $this->redirectToRoute('app_settings_mailboxes', status: Response::HTTP_SEE_OTHER);
    }

    private function form(Request $request, ConnectedAccount $account, ?string $note, bool $new): Response
    {
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('settings', $request->getPayload()->getString('_token'))) {
                throw new NotFoundHttpException();
            }
            try {
                $this->save($request, $account, $new);
                $this->addFlash('saved', $new ? t('{name} is connected', ['name' => $account->title()]) : 'Saved');

                return new RedirectResponse($new ? '/s/'.$account->id.'/mail' : $this->generateUrl('app_settings_mailboxes'), Response::HTTP_SEE_OTHER);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('settings/mailbox_form.html.twig', ['section' => 'mailboxes', 'account' => $account, 'new' => $new, 'note' => $note, 'error' => $error, 'hues' => range(0, 11)], new Response(status: null === $error ? 200 : 422));
    }

    private function save(Request $request, ConnectedAccount $account, bool $new): void
    {
        $p = $request->getPayload();
        $account->label = mb_substr(trim($p->getString('label')), 0, 40);
        $account->hue = max(0, min(11, Input::int($p, 'hue')));
        self::servers($request, $account);
        $password = $p->getString('password');
        $key = $this->credentials->key($request, $account->owner);
        if ('' === $password && !$new) {
            $password = $this->keys->unseal($key, $account->secret) ?? throw new \InvalidArgumentException('Enter the password of this mailbox.');
        }
        self::check($this->validator, $account, $password);
        if ($account->address === $account->owner) {
            throw new \InvalidArgumentException('This is your own mailbox.');
        }
        $this->test($account, $password);
        $account->secret = $this->keys->seal($key, $password);
        try {
            $this->accounts->save($account);
        } catch (UniqueConstraintViolationException $e) {
            throw new \InvalidArgumentException('This mailbox is already connected.', 0, $e);
        }
        if ($new) {
            // It starts like the account, then lives its own life.
            $from = $this->settings->forAddress($account->owner);
            $settings = new UserSettings($account->dataKey());
            $settings->inheritFrom($from);
            $this->settings->save($settings);
            $this->notifier->alert($account->owner, 'Mailbox connected', 'The mailbox {address} was connected to your account.', ['address' => $account->address]);
        }
    }

    public static function servers(Request $request, ConnectedAccount $account): void
    {
        $p = $request->getPayload();
        $account->address = mb_strtolower(trim($p->getString('address')));
        $account->username = trim($p->getString('username')) ?: $account->address;
        $account->imapHost = mb_strtolower(trim($p->getString('imap_host')));
        $account->imapPort = Input::int($p, 'imap_port', 993);
        $account->smtpHost = mb_strtolower(trim($p->getString('smtp_host')));
        $account->smtpPort = Input::int($p, 'smtp_port', 465);
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function check(ValidatorInterface $validator, ConnectedAccount $account, string $password): void
    {
        foreach ($validator->validate($account) as $violation) {
            if ('smtpHost' === $violation->getPropertyPath() && '' === $account->smtpHost) {
                continue;
            }
            throw new \InvalidArgumentException((string) $violation->getMessage());
        }
        if ('' === $password || \strlen($password) > 1000) {
            throw new \InvalidArgumentException('Enter the password of this mailbox.');
        }
    }

    private function test(ConnectedAccount $account, #[\SensitiveParameter] string $password): void
    {
        self::tryConnection($this->imap, $this->limiter, $account, $password);
    }

    /**
     * @throws \InvalidArgumentException when it does not open
     */
    public static function tryConnection(ImapConnector $imap, RateLimiterFactoryInterface $limiter, ConnectedAccount $account, #[\SensitiveParameter] string $password): void
    {
        // Not a way to guess passwords elsewhere from here.
        if (!$limiter->create($account->owner)->consume()->isAccepted()) {
            throw new \InvalidArgumentException('Too many tries. Wait 15 minutes.');
        }
        try {
            $imap->connectTo($account, $password)->logout();
        } catch (InvalidCredentials $e) {
            throw new \InvalidArgumentException('The server refused this password. Some providers want a password made for applications.', 0, $e);
        } catch (MailServerUnavailable $e) {
            throw new \InvalidArgumentException('The IMAP server does not answer. Check its name and port.', 0, $e);
        }
    }

    private function own(MailUser $user, string $id): ConnectedAccount
    {
        $account = $this->accounts->own($user->getAddress(), $id);

        return ConnectedAccount::SPACE === $account?->mode ? $account : throw new NotFoundHttpException();
    }
}
