<?php

declare(strict_types=1);

namespace App\Theme;

/**
 * Themes shipped with Mailbox.
 */
final class BuiltinThemes
{
    public const string DEFAULT_LIGHT = 'daylight';
    public const string DEFAULT_DARK = 'midnight';

    /**
     * @return array<string, Theme> by id
     */
    public static function all(): array
    {
        $themes = [
            Theme::create('daylight', 'Daylight', Scheme::Light, [], true),
            Theme::create('paper', 'Paper', Scheme::Light, [
                'bg' => '#f6f1e7', 'surface' => '#fffdf8', 'surface-raised' => '#fffdf8', 'sidebar' => '#efe7d8',
                'border' => '#e2d8c6', 'text' => '#2b2620', 'text-muted' => '#6f6556',
                'accent' => '#a14b2a', 'accent-soft' => '#f4e2d8', 'selection' => '#f1dccf', 'focus' => '#a14b2a',
                'font' => 'serif', 'font-size' => '15px',
            ], true),
            Theme::create('meadow', 'Meadow', Scheme::Light, [
                'bg' => '#f2f6f3', 'sidebar' => '#e5eee8', 'border' => '#d6e2da',
                'accent' => '#1f7a55', 'accent-soft' => '#ddf0e6', 'selection' => '#d3ebde', 'focus' => '#1f7a55',
                'radius' => '12px', 'font' => 'humanist',
            ], true),
            Theme::create('contrast', 'High contrast', Scheme::Light, [
                'bg' => '#ffffff', 'surface' => '#ffffff', 'sidebar' => '#ffffff', 'border' => '#000000',
                'text' => '#000000', 'text-muted' => '#2b2b2b', 'accent' => '#0033cc', 'accent-soft' => '#e0e8ff',
                'selection' => '#ffe066', 'unread' => '#000000', 'focus' => '#d00000',
                'radius' => '4px', 'font-size' => '16px', 'shadow' => 'none',
            ], true),
            Theme::create('midnight', 'Midnight', Scheme::Dark, [], true),
            Theme::create('slate', 'Slate', Scheme::Dark, [
                'bg' => '#1a1d21', 'surface' => '#202429', 'surface-raised' => '#272c32', 'sidebar' => '#16191c',
                'border' => '#323840', 'accent' => '#d3a85f', 'accent-text' => '#1a1406', 'accent-soft' => '#3a3122',
                'selection' => '#3b3324', 'focus' => '#d3a85f', 'font' => 'geometric',
            ], true),
            Theme::create('aurora', 'Aurora', Scheme::Dark, [
                'bg' => '#0d1117', 'surface' => '#121826', 'surface-raised' => '#182033', 'sidebar' => '#0b0f1a',
                'border' => '#223049', 'accent' => '#4fd1c5', 'accent-text' => '#04201d', 'accent-soft' => '#123a3a',
                'selection' => '#16384a', 'focus' => '#4fd1c5', 'radius' => '12px',
            ], true),
        ];

        $byId = [];
        foreach ($themes as $theme) {
            $byId[$theme->id] = $theme;
        }

        return $byId;
    }
}
