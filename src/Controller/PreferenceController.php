<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\UserSettings;
use App\Http\LocalUrl;
use App\Locale\LocaleListener;
use App\Locale\Locales;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use App\Theme\Scheme;
use App\Theme\ThemeCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Theme and language, changed from the top bar of any page.
 */
final class PreferenceController extends AbstractController
{
    public function __construct(
        private readonly UserSettingsRepository $settings,
        private readonly ThemeCatalog $themes,
    ) {
    }

    /**
     * Saves the theme and tells which stylesheet to load: the page stays.
     */
    #[Route('/preferences/theme', name: 'app_preference_theme', methods: ['POST'])]
    public function theme(Request $request): Response
    {
        $settings = $this->own($request);
        $payload = $request->getPayload();
        $available = $this->themes->available($settings->getAddress());
        if ('' !== $payload->getString('color_mode')) {
            $settings->setColorMode($payload->getString('color_mode'));
        }
        foreach (['light_theme' => Scheme::Light, 'dark_theme' => Scheme::Dark] as $field => $scheme) {
            $id = $payload->getString($field);
            if (isset($available[$id]) && $available[$id]->scheme === $scheme) {
                Scheme::Light === $scheme ? $settings->setLightTheme($id) : $settings->setDarkTheme($id);
            }
        }
        $this->settings->save($settings);

        if ('json' === $request->getPreferredFormat()) {
            return new JsonResponse([
                'mode' => $settings->getColorMode(),
                'css' => $this->generateUrl('app_theme_css', ['v' => bin2hex(random_bytes(4))]),
            ]);
        }

        return $this->back($request);
    }

    #[Route('/preferences/language', name: 'app_preference_language', methods: ['POST'])]
    public function language(Request $request): Response
    {
        $settings = $this->own($request);
        $language = $request->getPayload()->getString('language');
        if (!\in_array($language, UserSettings::LANGUAGES, true)) {
            throw new BadRequestHttpException('Unknown language.');
        }
        $settings->language = $language;
        $settings->touch();
        $this->settings->save($settings);
        $response = $this->back($request);
        // Help and news have an address per language: the one without follows the choice.
        $target = (string) preg_replace('#^/('.Locales::PATTERN.')(?=/)#', '', $response->getTargetUrl());
        $response->setTargetUrl(LocalUrl::check($target) ?? $this->generateUrl('app_root'));
        // The sign-in page speaks the same language.
        'auto' === $language ? $response->headers->clearCookie(LocaleListener::COOKIE) : $response->headers->setCookie(self::cookie($language, $request));

        return $response;
    }

    /** Language of a visitor, kept in a cookie; back to the same page. */
    #[Route('/locale/{locale}', name: 'app_locale', requirements: ['locale' => Locales::PATTERN], methods: ['GET'])]
    public function locale(string $locale, Request $request): RedirectResponse
    {
        $back = LocalUrl::check($request->query->getString('back')) ?? $this->generateUrl('app_login');
        // Public pages have an address per language.
        $response = $this->redirect((string) preg_replace('#^/('.Locales::PATTERN.')(?=/|$|\?)#', '/'.$locale, $back));
        $response->headers->setCookie(self::cookie($locale, $request));

        return $response;
    }

    /** Light, dark or automatic, for a visitor. */
    #[Route('/color-mode/{mode}', name: 'app_color_mode', requirements: ['mode' => 'system|light|dark'], methods: ['GET'])]
    public function colorMode(string $mode, Request $request): Response
    {
        $response = 'json' === $request->query->getString('as') ? new JsonResponse(['mode' => $mode]) : $this->redirect(LocalUrl::check($request->query->getString('back')) ?? $this->generateUrl('app_login'));
        $response->headers->setCookie(Cookie::create(UserSettingsRepository::MODE_COOKIE, $mode, new \DateTimeImmutable('+1 year'), '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX));

        return $response;
    }

    private static function cookie(string $locale, Request $request): Cookie
    {
        return Cookie::create(LocaleListener::COOKIE, $locale, new \DateTimeImmutable('+1 year'), '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX);
    }

    private function own(Request $request): UserSettings
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);
        if (!$this->isCsrfTokenValid('settings', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }

        return $this->settings->forAddress($user->dataKey());
    }

    private function back(Request $request): RedirectResponse
    {
        return $this->redirect(LocalUrl::check($request->getPayload()->getString('back')) ?? $this->generateUrl('app_mailbox'), Response::HTTP_SEE_OTHER);
    }
}
