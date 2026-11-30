<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Security\MailUser;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorFormRendererInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Twig\Environment;

/**
 * The second step of signing in, whatever the method.
 */
final readonly class CodeFormRenderer implements TwoFactorFormRendererInterface
{
    public function __construct(
        private Environment $twig,
        private Security $security,
        private RequestStack $requests,
    ) {
    }

    public function renderForm(Request $request, array $templateVars): Response
    {
        $user = $this->security->getUser();

        return new Response($this->twig->render('security/two_factor.html.twig', $templateVars + [
            'settings' => $user instanceof MailUser ? $user->twoFactor() : null,
            'address' => $user?->getUserIdentifier(),
        ]), headers: ['Cache-Control' => 'no-store']);
    }

    public function warn(string $message): void
    {
        $session = $this->requests->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('error', $message);
        }
    }
}
