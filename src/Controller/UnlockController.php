<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserSettingsRepository;
use App\Repository\WebSessionRepository;
use App\Security\CredentialVault;
use App\Security\MailKey;
use App\Security\MailUser;
use App\Security\Passkey\Passkeys;
use App\Security\RequiresSudo;
use App\Security\WebSessionListener;
use App\Server\AgentException;
use App\Server\AuditLog;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** Keys of encrypted messages: unlocking them, and the recovery key. */
final class UnlockController extends AbstractController
{
    public function __construct(
        private readonly MailServerAgent $agent,
        private readonly CredentialVault $vault,
        private readonly WebSessionListener $sessions,
        private readonly WebSessionRepository $webSessions,
        private readonly SecurityNotifier $notifier,
        private readonly AuditLog $audit,
        private readonly Passkeys $passkeys,
        private readonly UserSettingsRepository $userSettings,
    ) {
    }

    #[Route('/unlock', name: 'app_unlock', methods: ['GET', 'POST'])]
    public function unlock(Request $request, #[CurrentUser] MailUser $user, #[Target('sudo')] RateLimiterFactoryInterface $limiter): Response
    {
        if (true !== $request->getSession()->get(MailKey::LOCKED)) {
            return $this->redirectToRoute('app_mailbox');
        }
        $error = null;
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            $password = $this->vault->password($request);
            if (!$this->isCsrfTokenValid('settings', $p->getString('_token')) || null === $password) {
                return $this->redirectToRoute('app_login');
            }
            try {
                if ('restart' === $p->getString('do')) {
                    if (mb_strtolower(trim($p->getString('confirm'))) !== $user->getAddress()) {
                        throw new \InvalidArgumentException('Type your address to confirm.');
                    }
                    $key = $this->agent->restartMailKey($user->getAddress(), $password);
                    $this->passkeys->forgetAll($user->getAddress());
                    // The former recovery key opens nothing of the new messages.
                    $own = $this->userSettings->forAddress($user->getAddress());
                    $own->recoveryKeyAt = null;
                    $this->userSettings->save($own);
                    $this->audit->record('keys.restart', $user->getAddress());
                    $this->notifier->alert($user->getAddress(), 'New encryption keys', 'Your account has new encryption keys. Messages received before can no longer be read.');
                } else {
                    if (!$limiter->create('unlock:'.$user->getAddress())->consume()->isAccepted()) {
                        throw new \InvalidArgumentException('Too many tries. Wait 15 minutes.');
                    }
                    $key = $this->agent->recoverMailKey($user->getAddress(), $p->getString('secret'), $password) ?? throw new \InvalidArgumentException('This is neither your recovery key nor your former password.');
                    $this->notifier->alert($user->getAddress(), 'Messages unlocked', 'Your messages were unlocked after a change of password.');
                }
                $this->vault->setMailKey($request, $key);
                $request->getSession()->remove(MailKey::LOCKED);
                $id = $request->getSession()->get(WebSessionListener::KEY);
                $session = \is_string($id) ? $this->webSessions->open($id) : null;
                if (null !== $session) {
                    $this->sessions->givePassword($request, $session);
                }

                return $this->redirectToRoute('app_mailbox', status: Response::HTTP_SEE_OTHER);
            } catch (\InvalidArgumentException|AgentException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('security/unlock.html.twig', ['error' => $error], new Response(status: null === $error ? 200 : 422));
    }

    /** A new recovery key; the former one stops working. */
    #[Route('/settings/security/recovery-key', name: 'app_security_recovery_key', methods: ['POST'])]
    #[RequiresSudo]
    #[IsCsrfTokenValid('settings')]
    public function recoveryKey(Request $request, #[CurrentUser] MailUser $user, MailKey $mailKey, UserSettingsRepository $settings): Response
    {
        $key = $mailKey->current();
        if (null !== $key) {
            $request->getSession()->set('security.show', ['kind' => 'key', 'values' => [implode('-', str_split($this->agent->newRecoveryKey($user->getAddress(), $key), 4))]]);
            $own = $settings->forAddress($user->getAddress());
            $own->recoveryKeyAt = new \DateTimeImmutable();
            $settings->save($own);
            $this->notifier->alert($user->getAddress(), 'New recovery key', 'A recovery key of your messages was created. A former one no longer works.');
        }

        return $this->redirectToRoute('app_settings_security', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/settings/security/recovery-key/delete', name: 'app_security_recovery_key_delete', methods: ['POST'])]
    #[RequiresSudo]
    #[IsCsrfTokenValid('settings')]
    public function dropRecoveryKey(#[CurrentUser] MailUser $user, MailKey $mailKey): Response
    {
        $key = $mailKey->current();
        if (null !== $key) {
            $this->agent->dropRecoveryKey($user->getAddress(), $key);
            $own = $this->userSettings->forAddress($user->getAddress());
            $own->recoveryKeyAt = null;
            $this->userSettings->save($own);
            $this->notifier->alert($user->getAddress(), 'Recovery key deleted', 'The recovery key of your messages was deleted.');
            $this->addFlash('done', 'Recovery key deleted');
        }

        return $this->redirectToRoute('app_settings_security', status: Response::HTTP_SEE_OTHER);
    }
}
