<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserSettingsRepository;
use App\Theme\BuiltinThemes;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Preferences of one mailbox, keyed by its address.
 */
#[ORM\Entity(repositoryClass: UserSettingsRepository::class)]
class UserSettings
{
    public const COLOR_MODES = ['system', 'light', 'dark'];
    public const DENSITIES = ['compact', 'comfortable', 'spacious'];
    public const READING_PANES = ['right', 'bottom', 'off'];

    #[ORM\Id]
    #[ORM\Column(length: 254)]
    private string $address;

    /** "system" follows the operating system between the light and dark theme. */
    #[ORM\Column(length: 10)]
    private string $colorMode = 'system';

    #[ORM\Column(length: 64)]
    private string $lightTheme = BuiltinThemes::DEFAULT_LIGHT;

    #[ORM\Column(length: 64)]
    private string $darkTheme = BuiltinThemes::DEFAULT_DARK;

    #[ORM\Column(length: 12)]
    private string $density = 'comfortable';

    #[ORM\Column(length: 8)]
    private string $readingPane = 'right';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $address)
    {
        $this->address = mb_strtolower($address);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getColorMode(): string
    {
        return $this->colorMode;
    }

    public function setColorMode(string $mode): void
    {
        $this->colorMode = \in_array($mode, self::COLOR_MODES, true) ? $mode : 'system';
        $this->touch();
    }

    public function getLightTheme(): string
    {
        return $this->lightTheme;
    }

    public function setLightTheme(string $id): void
    {
        $this->lightTheme = $id;
        $this->touch();
    }

    public function getDarkTheme(): string
    {
        return $this->darkTheme;
    }

    public function setDarkTheme(string $id): void
    {
        $this->darkTheme = $id;
        $this->touch();
    }

    public function getDensity(): string
    {
        return $this->density;
    }

    public function setDensity(string $density): void
    {
        $this->density = \in_array($density, self::DENSITIES, true) ? $density : 'comfortable';
        $this->touch();
    }

    public function getReadingPane(): string
    {
        return $this->readingPane;
    }

    public function setReadingPane(string $pane): void
    {
        $this->readingPane = \in_array($pane, self::READING_PANES, true) ? $pane : 'right';
        $this->touch();
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
