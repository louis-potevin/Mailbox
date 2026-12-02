<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AppPassword;
use App\Repository\AppPasswordRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\PasskeyRepository;
use App\Repository\TwoFactorRepository;
use App\Repository\WebSessionRepository;
use App\Security\Credentials;
use App\Security\MailKey;
use App\Security\MailPassword;
use App\Security\MailUser;
use App\Security\Passkey\Passkeys;
use App\Security\PasswordCheck;
use App\Security\RequiresSudo;
use App\Security\SessionEnder;
use App\Security\TwoFactor\CodeSender;
use App\Security\TwoFactor\PolicyListener;
use App\Security\TwoFactor\TwoFactorManager;
use App\Security\WebSessionListener;
use App\Server\AgentException;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

use function Symfony\Component\Translation\t;

/**
 * Settings › Security: password, second step, application passwords,
 * signed-in browsers.
 */
#[Route('/settings/security')]
#[RequiresSudo]
final class SecuritySettingsController extends AbstractController
{
    /** Shown once, right after being created. */
    private const string SHOW = 'security.show';
    private const string PENDING = 'security.pending';

    public function __construct(
        private readonly TwoFactorRepository $twoFactor,
        private readonly \App\Security\PasswordChecker $passwords,
        private readonly TwoFactorManager $manager,
        private readonly AppPasswordRepository $appPasswords,
        private readonly PasskeyRepository $passkeys,
        private readonly WebSessionRepository $sessions,
        private readonly CodeSender $sender,
        private readonly MailServerAgent $agent,
        private readonly PolicyListener $policy,
        private readonly PasswordCheck $check,
        private readonly SessionEnder $ender,
        #[Autowire(param: 'mailbox.hostname')] private readonly string $hostname,
    ) {
    }

    #[Route('', name: 'app_settings_security', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] MailUser $user, Passkeys $passkeys): Response
    {
        $current = $request->getSession()->get(WebSessionListener::KEY);

        return $this->render('settings/security.html.twig', [
            'section' => 'security',
            'two' => $this->twoFactor->forOwnerOrNew($user->getAddress()),
            'required' => $this->policy->isRequired($user),
            'can_text' => $this->sender->canText(),
            'can_mail' => $this->sender->canMail(),
            'agent' => $this->agent->isConfigured(),
            'passkeys' => $this->passkeys->forOwner($user->getAddress()),
            'passkeys_here' => $passkeys->isPossibleHere(),
            'apps' => $this->appPasswords->forOwner($user->getAddress()),
            'sessions' => $this->sessions->forOwner($user->getAddress()),
            'current_session' => \is_string($current) ? hash('sha256', $current) : '',
            'server' => ['imap' => $this->hostname.', 993 (TLS)', 'smtp' => $this->hostname.', 587 (STARTTLS)'],
            'shown' => $request->getSession()->remove(self::SHOW),
        ]);
    }

    // ---- Password ------------------------------------------------------------------

    #[Route('/password', name: 'app_settings_password', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function password(Request $request, #[CurrentUser] MailUser $user, Credentials $credentials, MailPassword $passwords, MailKey $mailKey, SecurityNotifier $notifier): RedirectResponse
    {
        $p = $request->getPayload();
        $new = $p->getString('new_password');
        $response = $this->back();
        $error = match (true) {
            !$this->agent->isConfigured() => 'Passwords are managed by your mail provider.',
            null !== ($weak = $this->passwords->problem($new, $user->getAddress())) => $weak,
            $new !== $p->getString('confirm_password') => 'The two new passwords are different.',
            default => null,
        };
        try {
            if (null !== $error) {
                throw new \InvalidArgumentException($error);
            }
            $this->agent->changeOwnPassword($user->getAddress(), $p->getString('current_password'), $new, $mailKey->current());
            $credentials->change($request, $response, $user->getAddress(), $passwords->effective($user->getAddress(), $new));
            $this->endOtherSessions($request, $user);
            $notifier->alert($user->getAddress(), 'Your password was changed', 'The password of your account was changed.');
            $this->addFlash('saved', 'Password changed. Your other devices were signed out.');
        } catch (\InvalidArgumentException|AgentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $response;
    }

    // ---- Second step ---------------------------------------------------------------

    #[Route('/setup/{method}', name: 'app_security_setup', requirements: ['method' => 'totp|email|sms'], methods: ['GET'])]
    public function setup(string $method, Request $request, #[CurrentUser] MailUser $user, InstanceSettingsRepository $instance): Response
    {
        $this->available($method);
        $pending = $this->pending($request, $method);
        $context = ['section' => 'security', 'method' => $method, 'pending' => null];
        if ('totp' === $method) {
            // The same code stays on screen after a typing mistake.
            $totp = $this->manager->newTotp($user->getAddress(), $instance->current()->name, $pending['value'] ?? null);
            $request->getSession()->set(self::PENDING, ['method' => 'totp', 'value' => $totp->getSecret(), 'at' => time()]);
            $context['secret'] = implode(' ', str_split($totp->getSecret(), 4));
            $context['uri'] = $totp->getProvisioningUri();
            $context['qr'] = new Builder(writer: new SvgWriter(), data: $totp->getProvisioningUri(), size: 220, margin: 12)->build()->getDataUri();
        } else {
            $context['pending'] = $pending['value'] ?? null;
        }

        $response = $this->render('settings/security_setup.html.twig', $context);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /** First step for mail and SMS: where codes go. A code is sent there. */
    #[Route('/destination/{method}', name: 'app_security_destination', requirements: ['method' => 'email|sms'], methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function destination(string $method, Request $request, #[CurrentUser] MailUser $user, #[Autowire(param: 'mailbox.domain')] string $domain): RedirectResponse
    {
        $this->available($method);
        $value = trim($request->getPayload()->getString('destination'));
        try {
            if ('email' === $method) {
                $value = mb_strtolower($value);
                if (false === filter_var($value, \FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Enter a valid address.');
                }
                if ($value === mb_strtolower($user->getAddress())) {
                    throw new \InvalidArgumentException('Use another address than this account’s: you could not read the code before signing in.');
                }
            } else {
                $value = (string) preg_replace('/[\s().-]/', '', $value);
                $value = str_starts_with($value, '00') ? '+'.substr($value, 2) : $value;
                if (1 !== preg_match('/^\+[1-9]\d{7,14}$/', $value)) {
                    throw new \InvalidArgumentException('Enter the number with its country code, such as +33 6 12 34 56 78.');
                }
            }
            $this->sender->send($method, 'setup', $user->getAddress(), $value);
            $request->getSession()->set(self::PENDING, ['method' => $method, 'value' => $value, 'at' => time()]);
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_security_setup', ['method' => $method], Response::HTTP_SEE_OTHER);
    }

    #[Route('/enable/{method}', name: 'app_security_enable', requirements: ['method' => 'totp|email|sms'], methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function enable(string $method, Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $this->available($method);
        $pending = $this->pending($request, $method);
        $code = (string) preg_replace('/\s/', '', $request->getPayload()->getString('code'));
        $valid = isset($pending['value']) && ('totp' === $method
            ? $this->manager->checkTotp($pending['value'], $code)
            : $this->sender->verify($method, 'setup', $user->getAddress(), $pending['value'], $code));
        if (!$valid) {
            $this->addFlash('error', 'This code is not correct, or too old.');

            return $this->redirectToRoute('app_security_setup', ['method' => $method], Response::HTTP_SEE_OTHER);
        }
        $codes = $this->manager->enable($user->getAddress(), $method, $pending['value']);
        $request->getSession()->remove(self::PENDING);
        $this->endOtherSessions($request, $user);
        if ([] !== $codes) {
            $this->show($request, 'recovery', $codes);
        }
        $this->addFlash('saved', 'Verification method added');

        return $this->back();
    }

    #[Route('/disable/{method}', name: 'app_security_disable', requirements: ['method' => 'totp|email|sms'], methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function disable(string $method, Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $response = $this->back();
        try {
            $settings = $this->twoFactor->forOwnerOrNew($user->getAddress());
            $last = [$method] === $settings->methods();
            if ($last && $this->policy->isRequired($user)) {
                throw new \InvalidArgumentException('Two-step verification is required here: add another method first.');
            }
            $password = $this->checkedPassword($request, $user);
            $on = $this->manager->disable($request, $response, $user->getAddress(), $method, $password);
            $this->addFlash('saved', $on ? 'Verification method removed' : 'Two-step verification is off');
        } catch (\InvalidArgumentException|AgentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $response;
    }

    /** The account's password stops working in mail applications. */
    #[Route('/protect', name: 'app_security_protect', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function protect(Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $response = $this->back();
        try {
            if (!$user->hasTwoFactor()) {
                throw new \InvalidArgumentException('Turn on two-step verification first.');
            }
            $this->manager->protectMailServer($request, $response, $user->getAddress(), $this->checkedPassword($request, $user));
            $this->endOtherSessions($request, $user);
            $this->addFlash('saved', 'Mail applications now need their own password');
        } catch (\InvalidArgumentException|AgentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $response;
    }

    #[Route('/preferred', name: 'app_security_preferred', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function preferred(Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $settings = $this->twoFactor->forOwnerOrNew($user->getAddress());
        $method = $request->getPayload()->getString('preferred');
        if (\in_array($method, $settings->methods(), true)) {
            $settings->preferred = $method;
            $this->twoFactor->save($settings);
            $this->addFlash('saved', 'Saved');
        }

        return $this->back();
    }

    #[Route('/recovery', name: 'app_security_recovery', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function recovery(Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        if ($user->hasTwoFactor()) {
            $this->show($request, 'recovery', $this->manager->renewRecoveryCodes($user->getAddress()));
        }

        return $this->back();
    }

    #[Route('/trusted', name: 'app_security_trusted', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function trusted(#[CurrentUser] MailUser $user): RedirectResponse
    {
        $this->manager->forgetTrustedBrowsers($user->getAddress());
        $this->addFlash('saved', 'Every browser will ask for a code again');

        return $this->back();
    }

    // ---- Application passwords -----------------------------------------------------

    #[Route('/apps', name: 'app_security_app_create', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function createApp(Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $p = $request->getPayload();
        $name = mb_substr(trim($p->getString('name')), 0, 80);
        $usage = $p->getString('usage');
        try {
            if ('' === $name || !\in_array($usage, AppPassword::USAGES, true)) {
                throw new \InvalidArgumentException('Name the application.');
            }
            if (\count($this->appPasswords->forOwner($user->getAddress())) >= 30) {
                throw new \InvalidArgumentException('Remove application passwords you no longer use first.');
            }
            $this->show($request, 'app', [$name, $this->manager->createAppPassword($user->getAddress(), $name, $usage)]);
        } catch (\InvalidArgumentException|AgentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->back();
    }

    #[Route('/apps/{id}/delete', name: 'app_security_app_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function deleteApp(string $id, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $app = $this->appPasswords->find($id);
        if (null === $app || $app->owner !== mb_strtolower($user->getAddress())) {
            throw new NotFoundHttpException();
        }
        try {
            $this->manager->deleteAppPassword($app);
            $this->addFlash('done', t('{name} can no longer connect', ['name' => $app->name]));
        } catch (AgentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->back();
    }

    // ---- Signed-in browsers --------------------------------------------------------

    #[Route('/sessions', name: 'app_security_sessions', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function endSession(Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $id = $request->getPayload()->getString('id');
        if ('' === $id) {
            $this->endOtherSessions($request, $user);
            $this->addFlash('done', 'Your other devices were signed out');

            return $this->back();
        }
        $session = $this->sessions->find($id);
        if (null === $session || $session->owner !== mb_strtolower($user->getAddress())) {
            throw new NotFoundHttpException();
        }
        $this->ender->end($session);
        $this->addFlash('done', t('{device} signed out', ['device' => $session->device()]));

        return $this->back();
    }

    // --------------------------------------------------------------------------------

    private function endOtherSessions(Request $request, MailUser $user): void
    {
        $current = $request->getSession()->get(WebSessionListener::KEY);
        $this->ender->endAll($user->getAddress(), \is_string($current) ? $current : null);
    }

    /** The password typed with the form, checked against the open session. */
    private function checkedPassword(Request $request, MailUser $user): string
    {
        $password = $request->getPayload()->getString('password');
        if (!$this->check->isCorrect($request, $user->getAddress(), $password)) {
            throw new \InvalidArgumentException('Your password is not correct.');
        }

        return $password;
    }

    private function available(string $method): void
    {
        if ('sms' === $method && !$this->sender->canText() || 'email' === $method && !$this->sender->canMail()) {
            throw new NotFoundHttpException();
        }
    }

    /**
     * @return array{method: string, value: string, at: int}|null
     */
    private function pending(Request $request, string $method): ?array
    {
        $pending = $request->getSession()->get(self::PENDING);

        if (!\is_array($pending) || !\is_string($pending['value'] ?? null) || !\is_int($pending['at'] ?? null)) {
            return null;
        }

        return $method === ($pending['method'] ?? '') && time() - $pending['at'] < 1800 ? ['method' => $method, 'value' => $pending['value'], 'at' => $pending['at']] : null;
    }

    /**
     * @param list<string> $values
     */
    private function show(Request $request, string $kind, array $values): void
    {
        $request->getSession()->set(self::SHOW, ['kind' => $kind, 'values' => $values]);
    }

    private function back(): RedirectResponse
    {
        return $this->redirectToRoute('app_settings_security', status: Response::HTTP_SEE_OTHER);
    }
}
