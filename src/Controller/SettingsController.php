<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\UserSettings;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use App\Theme\Scheme;
use App\Theme\ThemeCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/settings')]
final class SettingsController extends AbstractController
{
    public function __construct(
        private readonly UserSettingsRepository $settings,
        private readonly ThemeCatalog $themes,
    ) {
    }

    #[Route('', name: 'app_settings', methods: ['GET'])]
    public function index(): RedirectResponse
    {
        return $this->redirectToRoute('app_settings_appearance');
    }

    #[Route('/appearance', name: 'app_settings_appearance', methods: ['GET', 'POST'])]
    public function appearance(Request $request): Response
    {
        $address = $this->address();
        $settings = $this->settings->forAddress($address);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('settings', $request->getPayload()->getString('_token'))) {
                throw new BadRequestHttpException('Invalid CSRF token.');
            }
            $this->applyAppearance($settings, $request, $address);
            $this->settings->save($settings);
            $this->addFlash('saved', 'Appearance saved');

            return $this->redirectToRoute('app_settings_appearance', status: Response::HTTP_SEE_OTHER);
        }

        $available = $this->themes->available($address);

        return $this->render('settings/appearance.html.twig', [
            'section' => 'appearance',
            'settings' => $settings,
            'light_themes' => array_filter($available, static fn ($t) => Scheme::Light === $t->scheme),
            'dark_themes' => array_filter($available, static fn ($t) => Scheme::Dark === $t->scheme),
        ]);
    }

    private function applyAppearance(UserSettings $settings, Request $request, string $address): void
    {
        $payload = $request->getPayload();
        $available = $this->themes->available($address);

        $settings->setColorMode($payload->getString('color_mode', $settings->getColorMode()));
        $settings->setDensity($payload->getString('density', $settings->getDensity()));
        $settings->setReadingPane($payload->getString('reading_pane', $settings->getReadingPane()));

        // A theme must exist for this user and match the slot's scheme.
        foreach (['light_theme' => Scheme::Light, 'dark_theme' => Scheme::Dark] as $field => $scheme) {
            $id = $payload->getString($field);
            if ('' === $id) {
                continue;
            }
            if (!isset($available[$id]) || $available[$id]->scheme !== $scheme) {
                throw new BadRequestHttpException(sprintf('Unknown %s theme "%s".', $scheme->value, $id));
            }
            Scheme::Light === $scheme ? $settings->setLightTheme($id) : $settings->setDarkTheme($id);
        }
    }

    private function address(): string
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user->getAddress();
    }
}
