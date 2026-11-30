<?php

declare(strict_types=1);

namespace App\Theme;

use App\Entity\UserSettings;
use App\Repository\CustomThemeRepository;

/**
 * Themes a user can choose from, and the stylesheet of their settings.
 */
final readonly class ThemeCatalog
{
    public function __construct(private CustomThemeRepository $customThemes)
    {
    }

    /**
     * @return array<string, Theme> built-in themes first, then custom ones
     */
    public function available(?string $address): array
    {
        $themes = BuiltinThemes::all();
        if (null !== $address) {
            foreach ($this->customThemes->availableTo($address) as $custom) {
                $theme = $custom->toTheme();
                $themes[$theme->id] = $theme;
            }
        }

        return $themes;
    }

    /**
     * The theme with this id, or the default of the scheme when it is gone
     * (deleted or no longer shared).
     */
    public function resolve(string $id, Scheme $scheme, ?string $address): Theme
    {
        $themes = $this->available($address);
        $theme = $themes[$id] ?? null;
        if (null === $theme || $theme->scheme !== $scheme) {
            $theme = $themes[Scheme::Light === $scheme ? BuiltinThemes::DEFAULT_LIGHT : BuiltinThemes::DEFAULT_DARK];
        }

        return $theme;
    }

    /**
     * Stylesheet setting the design tokens for these settings. In "system"
     * mode, the browser switches between the light and the dark theme.
     */
    public function stylesheet(UserSettings $settings, ?string $address): string
    {
        $light = $this->resolve($settings->getLightTheme(), Scheme::Light, $address);
        $dark = $this->resolve($settings->getDarkTheme(), Scheme::Dark, $address);

        return match ($settings->getColorMode()) {
            'light' => self::block($light),
            'dark' => self::block($dark),
            default => self::block($light)."\n@media (prefers-color-scheme: dark) {\n".self::block($dark)."\n}",
        }."\n";
    }

    private static function block(Theme $theme): string
    {
        return \sprintf("/* %s */\n:root {\n  %s\n}", preg_replace('/[^\w \-]/u', '', $theme->name), $theme->declarations());
    }
}
