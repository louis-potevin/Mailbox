<?php

declare(strict_types=1);

namespace App\Controller;

use App\Beta\Feature;
use App\Entity\BlockedSender;
use App\Entity\InstanceSettings;
use App\Entity\Invitation;
use App\Entity\TwoFactor;
use App\Http\Input;
use App\Repository\AccountDeletionRepository;
use App\Repository\AuditEntryRepository;
use App\Repository\BlockedSenderRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\InvitationRepository;
use App\Repository\TwoFactorRepository;
use App\Repository\UserSettingsRepository;
use App\Security\SessionEnder;
use App\Security\TwoFactor\TwoFactorManager;
use App\Server\AccountCloser;
use App\Server\AccountData;
use App\Server\AgentException;
use App\Server\AuditLog;
use App\Server\Changes;
use App\Server\DnsChecker;
use App\Server\MailServerAgent;
use App\Theme\BuiltinThemes;
use App\Theme\Scheme;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

use function Symfony\Component\Translation\t;

/**
 * Administration of the instance: accounts, instance-wide block list,
 * server settings, DNS, branding, audit log. Every change is recorded.
 */
#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    public function __construct(
        private readonly MailServerAgent $agent,
        private readonly \App\Security\PasswordChecker $passwords,
        private readonly SessionEnder $sessionEnder,
        private readonly Changes $changes,
        private readonly UserSettingsRepository $userSettings,
        private readonly InstanceSettingsRepository $instance,
        private readonly BlockedSenderRepository $blocked,
        private readonly AuditEntryRepository $auditEntries,
        private readonly AuditLog $audit,
        private readonly DnsChecker $dns,
        private readonly AccountData $accountData,
        private readonly AccountCloser $closer,
        private readonly AccountDeletionRepository $deletions,
        private readonly TwoFactorRepository $twoFactor,
        private readonly TwoFactorManager $manager,
        private readonly InvitationRepository $invitations,
        private readonly ValidatorInterface $validator,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('', name: 'app_admin', methods: ['GET'])]
    public function dashboard(): Response
    {
        [$status, $statusError] = $this->tryAgent(fn (): array => $this->agent->status());
        [$accounts] = $this->tryAgent(fn (): array => $this->agent->accounts(limit: 0));

        return $this->section('dashboard', [
            'status' => $status,
            'status_error' => $statusError,
            'accounts' => $accounts ?? ['total' => 0, 'disabled' => 0],
            'recent' => $this->auditEntries->recent(8),
            'blocked_count' => \count($this->blocked->forOwner(null)),
        ]);
    }

    // ---- Accounts --------------------------------------------------------------------

    #[Route('/accounts', name: 'app_admin_accounts', methods: ['GET'])]
    public function accounts(Request $request): Response
    {
        $search = mb_strtolower(trim($request->query->getString('q')));
        $page = max(1, Input::int($request->query, 'page', 1));
        [$list, $error] = $this->tryAgent(fn (): array => $this->agent->accounts($search, 50 * ($page - 1)));
        $accounts = $list['accounts'] ?? [];
        $addresses = array_column($accounts, 'address');

        $deletions = [];
        foreach ($this->deletions->findBy(['owner' => $addresses]) as $deletion) {
            $deletions[$deletion->owner] = $deletion;
        }

        return $this->section('accounts', [
            'deletions' => $deletions,
            'with_2fa' => array_map(static fn (TwoFactor $t): string => $t->owner, array_filter($this->twoFactor->findBy(['owner' => $addresses]), static fn (TwoFactor $t): bool => $t->isEnabled())),
            'accounts' => $accounts,
            'page' => $page,
            'pages' => max(1, (int) ceil(($list['total'] ?? 0) / 50)),
            'total' => $list['total'] ?? 0,
            'agent_error' => $error,
            'search' => $search,
            'default_quota' => $this->instance->current()->defaultQuotaMb,
        ]);
    }

    #[Route('/accounts', name: 'app_admin_accounts_do', methods: ['POST'])]
    public function accountAction(Request $request): RedirectResponse
    {
        $this->checkToken($request);
        $p = $request->getPayload();
        $do = $p->getString('do');
        $address = mb_strtolower(trim($p->getString('address')));
        if ('create' === $do && !str_contains($address, '@')) {
            $address .= '@'.$this->domain;
        }
        if (false === filter_var($address, \FILTER_VALIDATE_EMAIL)) {
            $this->addFlash('error', 'Enter a valid address.');

            return $this->redirectToRoute('app_admin_accounts', status: Response::HTTP_SEE_OTHER);
        }
        $self = $address === mb_strtolower((string) $this->getUser()?->getUserIdentifier());

        try {
            switch ($do) {
                case 'create':
                    $password = $p->getString('password');
                    $generated = '' === $password;
                    if ($generated) {
                        $password = self::generatePassword();
                    } elseif (null !== ($weak = $this->passwords->problem($password, $address))) {
                        throw new \InvalidArgumentException($weak);
                    }
                    if (!str_ends_with($address, '@'.$this->domain)) {
                        throw new \InvalidArgumentException('Accounts must be on the domain of this instance.');
                    }
                    $this->agent->createAccount($address, $password, self::quota($p, $this->instance->current()->defaultQuotaMb));
                    // Nothing of a previous owner of this address.
                    $this->accountData->erase($address);
                    $own = $this->userSettings->forAddress($address);
                    $own->welcomed = false;
                    $this->userSettings->save($own);
                    $this->audit->record('account.create', $address, ['quota_mb' => self::quota($p, $this->instance->current()->defaultQuotaMb)]);
                    $this->addFlash('saved', t('{address} created', ['address' => $address]));
                    if ($generated) {
                        $this->addFlash('secret', ['address' => $address, 'password' => $password, 'reset' => false]);
                    }
                    break;
                case 'password':
                    $password = $p->getString('password') ?: self::generatePassword();
                    if (null !== ($weak = $this->passwords->problem($password, $address))) {
                        throw new \InvalidArgumentException($weak);
                    }
                    $this->agent->setPassword($address, $password);
                    // Whoever was signed in with the former one is signed out.
                    $this->sessionEnder->endAll($address, null);
                    $this->audit->record('account.password', $address);
                    $this->addFlash('saved', 'Password changed');
                    if ('' === $p->getString('password')) {
                        $this->addFlash('secret', ['address' => $address, 'password' => $password, 'reset' => true]);
                    }
                    break;
                case 'disable':
                case 'enable':
                    if ($self) {
                        throw new \InvalidArgumentException('You cannot disable your own account.');
                    }
                    $this->agent->setEnabled($address, 'enable' === $do);
                    $this->audit->record('account.'.$do, $address);
                    $this->addFlash('saved', t('{address} '.$do.'d', ['address' => $address]));
                    break;
                case 'quota':
                    $quota = self::quota($p, null);
                    $this->agent->setQuota($address, $quota);
                    $this->audit->record('account.quota', $address, ['quota_mb' => $quota]);
                    $this->addFlash('saved', 'Quota updated');
                    break;
                case 'delete':
                    if ($self) {
                        throw new \InvalidArgumentException('You cannot delete your own account.');
                    }
                    if ($p->getString('confirm') !== $address) {
                        throw new \InvalidArgumentException('Type the address to confirm the deletion.');
                    }
                    $this->closer->erase($address);
                    $this->audit->record('account.delete', $address);
                    $this->addFlash('done', t('{address} deleted', ['address' => $address]));
                    break;
                case 'reset-2fa':
                    $this->manager->reset($address);
                    $this->audit->record('account.reset_2fa', $address);
                    $this->addFlash('saved', t('Two-step verification is off for {address}', ['address' => $address]));
                    break;
                case 'keep':
                    $this->closer->cancel($address);
                    $this->audit->record('account.delete_cancel', $address);
                    $this->addFlash('saved', t('{address} is kept', ['address' => $address]));
                    break;
                default:
                    throw new BadRequestHttpException('Unknown operation.');
            }
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
            if ('create' === $do) {
                $this->addFlash('asked', ['address' => $p->getString('address'), 'quota' => $p->getString('quota_mb')]);
            }
        }

        return $this->redirectToRoute('app_admin_accounts', status: Response::HTTP_SEE_OTHER);
    }

    // ---- Access: sign-up, second step, API --------------------------------------------

    #[Route('/access', name: 'app_admin_access', methods: ['GET', 'POST'])]
    public function access(Request $request): Response
    {
        $settings = $this->instance->current();
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            $settings->twoFactorPolicy = $p->getString('two_factor_policy');
            $settings->registration = $p->getString('registration');
            $settings->homePage = $p->getBoolean('home_page');
            $settings->indexable = $p->getBoolean('indexable');
            $settings->apiEnabled = $p->getBoolean('api_enabled');
            $settings->apiPerMinute = Input::int($p, 'api_per_minute');
            $settings->apiPerHour = Input::int($p, 'api_per_hour');
            $settings->apiPerDay = Input::int($p, 'api_per_day');
            $settings->apiPerMonth = Input::int($p, 'api_per_month');
            $beta = $p->all('beta');
            foreach (Feature::cases() as $feature) {
                $state = $beta[$feature->value] ?? 'opt-in';
                $settings->beta[$feature->value] = \in_array($state, ['off', 'opt-in', 'on'], true) ? $state : 'opt-in';
            }

            $errors = [];
            foreach ($this->validator->validate($settings) as $violation) {
                $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
            }
            // Or they would lock themselves out of this page.
            if ('optional' !== $settings->twoFactorPolicy && true !== $this->twoFactor->forOwner((string) $this->getUser()?->getUserIdentifier())?->isEnabled()) {
                $errors['twoFactorPolicy'] = 'Set up two-step verification for your own account first.';
            }
            if ([] !== $errors) {
                return $this->section('access', ['features' => Feature::cases(), 'settings' => $settings, 'errors' => $errors, 'invitations' => $this->invitations->pending(), 'used' => $this->invitations->used(), 'shown' => null], 422);
            }
            $changes = $this->changes->of($settings);
            $this->instance->save($settings);
            $this->audit->record('access.update', 'instance', $changes);
            $this->addFlash('saved', 'Saved');

            return $this->redirectToRoute('app_admin_access', status: Response::HTTP_SEE_OTHER);
        }

        return $this->section('access', ['features' => Feature::cases(), 'settings' => $settings, 'errors' => [], 'invitations' => $this->invitations->pending(), 'used' => $this->invitations->used(), 'shown' => $request->getSession()->remove('admin.invitation')]);
    }

    #[Route('/invitations', name: 'app_admin_invitations', methods: ['POST'])]
    public function invitations(Request $request): Response
    {
        $this->checkToken($request);
        $p = $request->getPayload();
        if (Input::int($p, 'revoke') > 0) {
            $invitation = $this->invitations->find(Input::int($p, 'revoke'));
            if (null !== $invitation) {
                $this->invitations->remove($invitation);
                $this->audit->record('invitation.revoke', $invitation->note);
            }
        } else {
            $code = bin2hex(random_bytes(16));
            $note = mb_substr(trim($p->getString('note')), 0, 80);
            $this->invitations->save(new Invitation($code, $note, (string) $this->getUser()?->getUserIdentifier()));
            $this->audit->record('invitation.create', $note);
            $request->getSession()->set('admin.invitation', $this->generateUrl('app_register', ['invitation' => $code], UrlGeneratorInterface::ABSOLUTE_URL));
        }

        return $this->redirectToRoute('app_admin_access', status: Response::HTTP_SEE_OTHER);
    }

    // ---- Instance-wide block list ---------------------------------------------------

    #[Route('/blocklist', name: 'app_admin_blocklist', methods: ['GET', 'POST'])]
    public function blocklist(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            if ('delete' === $p->getString('do')) {
                $entry = $this->blocked->find(Input::int($p, 'id'));
                if (null === $entry || null !== $entry->owner) {
                    throw new NotFoundHttpException();
                }
                $this->blocked->remove($entry);
                $this->audit->record('blocklist.remove', $entry->pattern);
                $this->addFlash('done', t('{address} unblocked for everyone', ['address' => $entry->pattern]));
            } else {
                $entry = new BlockedSender(null, (string) $this->getUser()?->getUserIdentifier());
                $entry->setPattern($p->getString('pattern'));
                $entry->action = $p->getString('action', 'reject');
                $entry->note = trim($p->getString('note'));
                $errors = $this->validator->validate($entry);
                if (\count($errors) > 0) {
                    $this->addFlash('error', (string) $errors->get(0)->getMessage());
                } elseif (null !== $this->blocked->findOneBy(['owner' => null, 'pattern' => $entry->pattern])) {
                    $this->addFlash('error', 'This sender is already blocked.');
                } elseif ($entry->isDomain() && $entry->pattern === '@'.$this->domain) {
                    $this->addFlash('error', 'You cannot block your own domain.');
                } elseif (str_ends_with($entry->pattern, '@'.$this->domain)) {
                    // A person of this server is suspended, not blocked: blocking would
                    // also silence what they write to their own colleagues.
                    $this->addFlash('error', 'This address is an account of this server: suspend it from Accounts instead.');
                } else {
                    $this->blocked->save($entry);
                    $this->audit->record('blocklist.add', $entry->pattern, ['action' => $entry->action]);
                    $this->addFlash('saved', t('{address} blocked for everyone', ['address' => $entry->pattern]));
                }
            }
            $this->pushBlocklist();

            return $this->redirectToRoute('app_admin_blocklist', status: Response::HTTP_SEE_OTHER);
        }

        return $this->section('blocklist', ['entries' => $this->blocked->forOwner(null)]);
    }

    // ---- Server settings ---------------------------------------------------------------

    #[Route('/server', name: 'app_admin_server', methods: ['GET', 'POST'])]
    public function server(Request $request): Response
    {
        $settings = $this->instance->current();
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            $settings->maxMessageSizeMb = Input::int($p, 'max_message_size_mb');
            $settings->defaultQuotaMb = Input::int($p, 'default_quota_mb');
            $settings->outboundEnabled = $p->getBoolean('outbound_enabled');
            $settings->relayHost = trim($p->getString('relay_host'));
            $settings->maxRecipientsPerMessage = Input::int($p, 'max_recipients');
            $settings->maxMessagesPerHour = Input::int($p, 'max_messages_per_hour');
            $settings->greylisting = $p->getBoolean('greylisting');
            $settings->spamThreshold = Input::int($p, 'spam_threshold');
            $changes = $this->changes->of($settings);
            if (null !== $response = $this->saveInstance($settings, 'server')) {
                return $response;
            }
            $this->audit->record('server.settings', $this->domain, $changes);
            try {
                $this->agent->applySettings($settings);
                $this->addFlash('saved', 'Server settings saved and applied');
            } catch (AgentException $e) {
                $this->addFlash('error', t('Saved, but not applied: {reason}', ['reason' => t($e->getMessage())]));
            }

            return $this->redirectToRoute('app_admin_server', status: Response::HTTP_SEE_OTHER);
        }

        return $this->section('server', ['settings' => $settings, 'errors' => [], 'agent' => $this->agent->isConfigured()]);
    }

    // ---- DNS ---------------------------------------------------------------------------

    #[Route('/dns', name: 'app_admin_dns', methods: ['GET'])]
    public function dns(): Response
    {
        [$status] = $this->tryAgent(fn (): array => $this->agent->status());

        return $this->section('dns', [
            'checks' => $this->dns->run($status['dkim'] ?? null),
            'domain' => $this->dns->domain(),
            'hostname' => $this->dns->hostname(),
            'parameters' => $this->dns->parameters(),
        ]);
    }

    // ---- Branding -----------------------------------------------------------------------

    #[Route('/branding', name: 'app_admin_branding', methods: ['GET', 'POST'])]
    public function branding(Request $request): Response
    {
        $settings = $this->instance->current();
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            $settings->name = trim($p->getString('name'));
            $settings->tagline = trim($p->getString('tagline'));
            $settings->loginNotice = trim($p->getString('login_notice'));
            $settings->supportAddress = trim($p->getString('support_address'));
            $settings->allowCustomThemes = $p->getBoolean('allow_custom_themes');
            if ($p->getBoolean('remove_logo')) {
                [$settings->logo, $settings->logoType] = [null, ''];
            }
            $file = $request->files->get('logo');
            if ($file instanceof UploadedFile) {
                $type = $file->isValid() ? (string) new \finfo(\FILEINFO_MIME_TYPE)->file($file->getPathname()) : '';
                $size = $file->isValid() ? @getimagesize($file->getPathname()) : false;
                if (!\in_array($type, ['image/png', 'image/webp', 'image/jpeg'], true) || false === $size || $file->getSize() > 200_000 || $size[0] > 1024 || $size[1] > 1024) {
                    $this->addFlash('error', 'The logo must be a PNG, WebP or JPEG image of 200 KB at most, and 1024 pixels at most on each side.');

                    return $this->redirectToRoute('app_admin_branding', status: Response::HTTP_SEE_OTHER);
                }
                [$settings->logo, $settings->logoType] = [base64_encode((string) file_get_contents($file->getPathname())), $type];
            }
            $themes = BuiltinThemes::all();
            foreach (['default_light_theme' => Scheme::Light, 'default_dark_theme' => Scheme::Dark] as $field => $scheme) {
                $id = $p->getString($field);
                if (isset($themes[$id]) && $themes[$id]->scheme === $scheme) {
                    Scheme::Light === $scheme ? $settings->defaultLightTheme = $id : $settings->defaultDarkTheme = $id;
                }
            }
            $changes = $this->changes->of($settings);
            if (null !== $response = $this->saveInstance($settings, 'branding')) {
                return $response;
            }
            $this->audit->record('instance.branding', $settings->name, $changes);
            $this->addFlash('saved', 'Branding saved');

            return $this->redirectToRoute('app_admin_branding', status: Response::HTTP_SEE_OTHER);
        }

        return $this->section('branding', ['settings' => $settings, 'errors' => [], 'themes' => BuiltinThemes::all()]);
    }

    // ---- Audit log ----------------------------------------------------------------------

    #[Route('/audit', name: 'app_admin_audit', methods: ['GET'])]
    public function audit(Request $request): Response
    {
        $search = $request->query->getString('q');
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString('day')) ?: null;
        if ('csv' === $request->query->getString('as')) {
            return $this->auditCsv($search, $day);
        }
        $page = max(1, Input::int($request->query, 'page', 1));
        $entries = $this->auditEntries->recent(51, $search, $day, ($page - 1) * 50);

        return $this->section('audit', ['entries' => \array_slice($entries, 0, 50), 'more' => \count($entries) > 50, 'page' => $page, 'search' => $search, 'day' => $day]);
    }

    private function auditCsv(string $search, ?\DateTimeImmutable $day): Response
    {
        $out = fopen('php://temp', 'w+');
        if (false === $out) {
            throw new \RuntimeException('No room for the file.');
        }
        // A text that begins like a formula stays a text in a spreadsheet.
        $safe = static fn (string $v): string => 1 === preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
        fputcsv($out, ['date', 'who', 'action', 'target', 'details', 'ip'], escape: '');
        foreach ($this->auditEntries->recent(10000, $search, $day) as $e) {
            fputcsv($out, array_map($safe, [$e->at->format(\DATE_ATOM), $e->actor, $e->action, $e->target, implode(', ', array_map(static fn (string $k, mixed $v): string => $k.': '.(\is_bool($v) ? ($v ? 'yes' : 'no') : (string) $v), array_keys($e->details), $e->details)), $e->ip]), escape: '');
        }
        rewind($out);

        return new Response((string) stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="audit.csv"']);
    }

    // ---- Helpers --------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $context
     */
    private function section(string $section, array $context, int $status = 200): Response
    {
        return $this->render('admin/'.$section.'.html.twig', $context + [
            'section' => $section,
            'agent_configured' => $this->agent->isConfigured(),
            'domain' => $this->domain,
        ], new Response(status: $status));
    }

    private function saveInstance(InstanceSettings $settings, string $section): ?Response
    {
        $errors = [];
        foreach ($this->validator->validate($settings) as $violation) {
            $errors[$violation->getPropertyPath()] = $violation->getMessage();
        }
        if ([] !== $errors) {
            return $this->section($section, ['settings' => $settings, 'errors' => $errors, 'agent' => $this->agent->isConfigured(), 'themes' => BuiltinThemes::all()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $settings->updatedAt = new \DateTimeImmutable();
        $this->instance->save($settings);

        return null;
    }

    private function pushBlocklist(): void
    {
        try {
            $this->agent->setBlocklist(array_map(
                static fn (BlockedSender $b): array => ['pattern' => $b->pattern, 'action' => $b->action],
                $this->blocked->forOwner(null),
            ));
        } catch (AgentException $e) {
            $this->addFlash('error', t('Saved, but not applied: {reason}', ['reason' => t($e->getMessage())]));
        }
    }

    /**
     * @template T
     *
     * @param callable(): T $call
     *
     * @return array{0: T|null, 1: string|null}
     */
    private function tryAgent(callable $call): array
    {
        try {
            return [$call(), null];
        } catch (AgentException $e) {
            return [null, $e->getMessage()];
        }
    }

    /** 20 characters from an alphabet without look-alikes (about 115 bits). */
    private static function generatePassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $password = '';
            for ($i = 0; $i < 20; ++$i) {
                $password .= $alphabet[random_int(0, \strlen($alphabet) - 1)];
            }
            $password = implode('-', str_split($password, 5));
        } while ([] !== \App\Security\PasswordPolicy::missing($password));

        return $password;
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('admin', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
    }

    /**
     * A quota typed in megabytes: 0 means no limit, so anything else that is not
     * a whole number of at least 0 is refused rather than read as 0.
     *
     * @param InputBag<bool|float|int|string> $p
     */
    public static function quota(InputBag $p, ?int $default): int
    {
        $value = trim($p->getString('quota_mb'));
        if ('' === $value && null !== $default) {
            return $default;
        }
        if (1 !== preg_match('/^\d{1,9}$/', $value)) {
            throw new \InvalidArgumentException('Enter the quota in MB: a whole number, 0 for no limit.');
        }

        return (int) $value;
    }
}
