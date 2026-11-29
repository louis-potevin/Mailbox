<?php

declare(strict_types=1);

namespace App\Theme;

enum Scheme: string
{
    case Light = 'light';
    case Dark = 'dark';

    /**
     * @return array<string, string> a complete, valid set of tokens
     */
    public function defaults(): array
    {
        return match ($this) {
            self::Light => [
                'bg' => '#f4f5f7', 'surface' => '#ffffff', 'surface-raised' => '#ffffff', 'sidebar' => '#eef0f3',
                'border' => '#dfe2e7', 'text' => '#1c1f24', 'text-muted' => '#5f6670',
                'accent' => '#2f5fd0', 'accent-text' => '#ffffff', 'accent-soft' => '#e6edfb',
                'selection' => '#dbe6fb', 'unread' => '#1c1f24',
                'danger' => '#c62f3a', 'success' => '#1d7f4e', 'warning' => '#a35d00', 'focus' => '#2f5fd0',
                'radius' => '8px', 'font' => 'system', 'font-size' => '14px', 'shadow' => 'soft',
            ],
            self::Dark => [
                'bg' => '#111317', 'surface' => '#181b20', 'surface-raised' => '#1f232a', 'sidebar' => '#14161b',
                'border' => '#2a2f37', 'text' => '#e6e8eb', 'text-muted' => '#9aa1ab',
                'accent' => '#7aa2ff', 'accent-text' => '#0b1020', 'accent-soft' => '#1d2740',
                'selection' => '#243150', 'unread' => '#ffffff',
                'danger' => '#ff6b72', 'success' => '#4cc38a', 'warning' => '#e3a33a', 'focus' => '#7aa2ff',
                'radius' => '8px', 'font' => 'system', 'font-size' => '14px', 'shadow' => 'none',
            ],
        };
    }
}
