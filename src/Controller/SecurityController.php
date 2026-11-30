<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LocalUrl;
use App\Repository\PasskeyRepository;
use App\Security\MailUser;
use App\Security\Passkey\Passkeys;
use App\Security\PasswordCheck;
use App\Security\Sudo;
use Scheb\TwoFactorBundle\Security\Authentication\Token\TwoFactorTokenInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorProviderRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(Request $request, AuthenticationUtils $auth, Passkeys $passkeys): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_mailbox');
        }

        return $this->render('security/login.html.twig', [
            'passkeys' => $passkeys->isAvailable(),
            'passkeys_here' => $passkeys->isPossibleHere(),
            'asked_page' => 1 === preg_match('#/(settings|contacts|admin|folder|message|cleanup|compose|oauth)#', (string) $request->getSession()->get('_security.main.target_path')),
            'last_address' => $auth->getLastUsername(),
            'error' => $auth->getLastAuthenticationError(),
        ]);
    }

    /** Asks for the password again before a sensitive page (see Sudo). */
    #[Route('/confirm', name: 'app_sudo', methods: ['GET', 'POST'])]
    public function sudo(Request $request, #[CurrentUser] MailUser $user, PasswordCheck $check, Sudo $sudo, Passkeys $passkeys, PasskeyRepository $own): Response
    {
        $back = LocalUrl::check($request->query->getString('back')) ?? $this->generateUrl('app_settings_security');
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('sudo', $request->getPayload()->getString('_token'))) {
                throw new BadRequestHttpException('Invalid CSRF token.');
            }
            try {
                if ($check->isCorrect($request, $user->getAddress(), $request->getPayload()->getString('password'))) {
                    $sudo->grant($request);

                    return $this->redirect($back, Response::HTTP_SEE_OTHER);
                }
                $error = 'Your password is not correct.';
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('security/sudo.html.twig', ['back' => $back, 'error' => $error, 'passkeys' => [] !== $own->forOwner($user->getAddress()), 'passkeys_here' => $passkeys->isPossibleHere()], new Response(status: null === $error ? 200 : 422));
    }

    /** Sends the code of the second step again. */
    #[Route('/2fa/resend', name: 'app_2fa_resend', methods: ['POST'])]
    #[IsCsrfTokenValid('two-factor')]
    public function resend(TokenStorageInterface $tokens, TwoFactorProviderRegistry $providers): RedirectResponse
    {
        $token = $tokens->getToken();
        $name = $token instanceof TwoFactorTokenInterface ? $token->getCurrentTwoFactorProvider() : null;
        if (null !== $name && null !== $token?->getUser()) {
            $providers->getProvider($name)->prepareAuthentication($token->getUser());
            $this->addFlash('notice', 'A new code was sent.');
        }

        return $this->redirectToRoute('2fa_login', ['preferProvider' => $name], Response::HTTP_SEE_OTHER);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Handled by the firewall.');
    }
}
