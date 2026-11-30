<?php

declare(strict_types=1);

namespace App\Theme;

/**
 * A design token: one CSS custom property of the interface.
 *
 * Values come from built-in themes or from themes made by users and shared
 * on the instance, so every value is checked against its type before it is
 * written into a stylesheet: a theme can change how Mailbox looks, never
 * inject CSS (no url(), no braces, no comments).
 */
enum Token: string
{
    case Background = 'bg';
    case Surface = 'surface';
    case SurfaceRaised = 'surface-raised';
    case Sidebar = 'sidebar';
    case Border = 'border';
    case Text = 'text';
    case TextMuted = 'text-muted';
    case Accent = 'accent';
    case AccentText = 'accent-text';
    case AccentSoft = 'accent-soft';
    case Selection = 'selection';
    case Unread = 'unread';
    case Danger = 'danger';
    case Success = 'success';
    case Warning = 'warning';
    case Focus = 'focus';
    case Radius = 'radius';
    case Font = 'font';
    case FontSize = 'font-size';
    case Shadow = 'shadow';

    /** Font stacks a theme can choose from (no remote fonts: Plex is
     * served by the application). */
    public const FONTS = [
        'plex' => '"IBM Plex Sans", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
        'system' => 'system-ui, -apple-system, "Segoe UI", Roboto, Ubuntu, Cantarell, sans-serif',
        'humanist' => '"Seravek", "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", source-sans-pro, sans-serif',
        'geometric' => 'Avenir, Montserrat, Corbel, "URW Gothic", source-sans-pro, sans-serif',
        'serif' => 'Charter, "Bitstream Charter", "Sitka Text", Cambria, Georgia, serif',
        'mono' => 'ui-monospace, "Cascadia Code", "Source Code Pro", Menlo, Consolas, "DejaVu Sans Mono", monospace',
    ];

    /** Shadow presets, from flat to floating. */
    public const SHADOWS = [
        'none' => 'none',
        'soft' => '0 1px 2px rgb(0 0 0 / 6%), 0 2px 8px rgb(0 0 0 / 6%)',
        'strong' => '0 2px 4px rgb(0 0 0 / 10%), 0 8px 24px rgb(0 0 0 / 14%)',
    ];

    private const COLOR = '/^(#[0-9a-f]{3,4}|#[0-9a-f]{6}|#[0-9a-f]{8}|(rgb|hsl)a?\(\s*[\d.]+%?(\s*[,\s]\s*[\d.]+%?){2}(\s*[,\/]\s*[\d.]+%?)?\s*\))$/i';
    private const LENGTH = '/^\d{1,3}(\.\d{1,3})?(px|rem)$/';

    public function cssName(): string
    {
        return '--mb-'.$this->value;
    }

    public function label(): string
    {
        return ucfirst(str_replace('-', ' ', $this->value));
    }

    public function isColor(): bool
    {
        return !\in_array($this, [self::Radius, self::Font, self::FontSize, self::Shadow], true);
    }

    /**
     * The value to write in CSS, or null when it is not valid for this token.
     */
    public function normalize(string $value): ?string
    {
        $value = trim($value);

        return match (true) {
            $this->isColor() => 1 === preg_match(self::COLOR, $value) ? strtolower($value) : null,
            self::Radius === $this => 1 === preg_match(self::LENGTH, $value) && (float) $value <= 32 ? $value : null,
            self::FontSize === $this => 1 === preg_match(self::LENGTH, $value) && self::readableSize($value) ? $value : null,
            self::Font === $this => \array_key_exists($value, self::FONTS) ? $value : null,
            self::Shadow === $this => \array_key_exists($value, self::SHADOWS) ? $value : null,
        };
    }

    /**
     * The CSS value of an already normalized theme value (font and shadow
     * keys are expanded to their stacks).
     */
    public function css(string $normalized): string
    {
        return match ($this) {
            self::Font => self::FONTS[$normalized],
            self::Shadow => self::SHADOWS[$normalized],
            default => $normalized,
        };
    }

    private static function readableSize(string $value): bool
    {
        $px = str_ends_with($value, 'rem') ? (float) $value * 16 : (float) $value;

        return $px >= 12 && $px <= 22;
    }
}
