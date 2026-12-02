<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\InstanceSettingsRepository;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use App\Theme\ThemeCatalog;
use App\Theme\Token;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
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
        $address = $user instanceof MailUser ? $user->dataKey() : null;
        $css = $catalog->stylesheet(null === $address ? $settings->defaults() : $settings->forAddress($address), $address);

        $response = new Response($css, 200, ['Content-Type' => 'text/css; charset=UTF-8']);
        $response->setEtag(hash('xxh128', $css));
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }

    /** The instance's logo, when an administrator gave one. */
    #[Route('/logo', name: 'app_logo', methods: ['GET'])]
    public function logo(InstanceSettingsRepository $instance, Request $request): Response
    {
        $settings = $instance->current();
        if (null === $settings->logo) {
            throw $this->createNotFoundException();
        }
        $fresh = $request->query->getString('v') === $settings->logoVersion();

        return new Response((string) base64_decode($settings->logo, true), 200, [
            'Content-Type' => $settings->logoType,
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $fresh ? 'public, max-age=31536000, immutable' : 'public, max-age=300',
        ]);
    }

    /** Lets browsers install the application. */
    #[Route('/manifest.webmanifest', name: 'app_manifest', methods: ['GET'])]
    public function manifest(InstanceSettingsRepository $instance, AssetMapperInterface $assets, Request $request, \Symfony\Contracts\Translation\TranslatorInterface $translator): JsonResponse
    {
        $name = $instance->current()->name;
        $locale = $request->getLocale();

        return new JsonResponse([
            'name' => $name,
            'short_name' => $name,
            'lang' => $locale,
            'dir' => \in_array($locale, \App\Locale\Locales::RTL, true) ? 'rtl' : 'ltr',
            'start_url' => $this->generateUrl('app_mailbox'),
            'scope' => $this->generateUrl('app_root'),
            'display' => 'standalone',
            'background_color' => '#f4f5f7',
            'theme_color' => '#2f5fd0',
            'icons' => [['src' => $assets->getPublicPath('favicon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any']],
            'shortcuts' => [['name' => $translator->trans('New message'), 'url' => $this->generateUrl('app_compose')]],
        ], headers: ['Content-Type' => 'application/manifest+json']);
    }

    /**
     * Preview colours of every theme the user can choose, as classes
     * (.theme-preview--<id>), for the theme pickers.
     */
    #[Route('/themes.css', name: 'app_themes_css', methods: ['GET'])]
    public function previews(Request $request, ThemeCatalog $catalog): Response
    {
        $user = $this->getUser();
        $css = '';
        foreach ($catalog->available($user instanceof MailUser ? $user->dataKey() : null) as $theme) {
            $css .= \sprintf(
                ".theme-preview--%s { --p-bg: %s; --p-surface: %s; --p-sidebar: %s; --p-border: %s; --p-text: %s; --p-muted: %s; --p-accent: %s; --p-radius: %s; }\n",
                preg_replace('/[^a-z0-9-]/', '', $theme->id),
                $theme->value(Token::Background),
                $theme->value(Token::Surface),
                $theme->value(Token::Sidebar),
                $theme->value(Token::Border),
                $theme->value(Token::Text),
                $theme->value(Token::TextMuted),
                $theme->value(Token::Accent),
                $theme->value(Token::Radius),
            );
        }

        $response = new Response($css, 200, ['Content-Type' => 'text/css; charset=UTF-8']);
        $response->setEtag(hash('xxh128', $css));
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }
}
