<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use App\Entity\UserSettings;
use App\Theme\ThemeCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ThemeController extends AbstractController
{
    /**
     * The design tokens of the current user (or the defaults on the sign-in
     * page), as a stylesheet: themes never need inline styles.
     */
    #[Route('/theme.css', name: 'app_theme_css', methods: ['GET'])]
    public function stylesheet(Request $request, ThemeCatalog $catalog, UserSettingsRepository $settings): Response
    {
        $user = $this->getUser();
        $address = $user instanceof MailUser ? $user->getAddress() : null;
        $css = $catalog->stylesheet(null === $address ? new UserSettings('anonymous') : $settings->forAddress($address), $address);

        $response = new Response($css, 200, ['Content-Type' => 'text/css; charset=UTF-8']);
        $response->setEtag(hash('xxh128', $css));
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }
}
