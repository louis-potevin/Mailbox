<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\InstanceSettingsRepository;
use App\Theme\BuiltinThemes;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Settings of the whole instance, edited by administrators (one row).
 */
#[ORM\Entity(repositoryClass: InstanceSettingsRepository::class)]
class InstanceSettings
{
    /** Always 1 (smallint: SQLite would take an INTEGER key for an auto-increment). */
    #[ORM\Id, ORM\Column(type: 'smallint')]
    public int $id = 1;

    // ---- Branding
    #[ORM\Column(length: 40)]
    #[Assert\NotBlank, Assert\Length(max: 40)]
    public string $name = 'Mailbox';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $tagline = '';

    /** Message on the sign-in page (maintenance, help). */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\Length(max: 500)]
    public string $loginNotice = '';

    #[ORM\Column(length: 254)]
    #[Assert\Email]
    public string $supportAddress = '';

    #[ORM\Column(length: 64)]
    public string $defaultLightTheme = BuiltinThemes::DEFAULT_LIGHT;

    #[ORM\Column(length: 64)]
    public string $defaultDarkTheme = BuiltinThemes::DEFAULT_DARK;

    #[ORM\Column]
    public bool $allowCustomThemes = true;

    // ---- Mail server (applied through the mail server agent)
    #[ORM\Column]
    #[Assert\Range(min: 1, max: 200)]
    public int $maxMessageSizeMb = 25;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 1048576)]
    public int $defaultQuotaMb = 2048;

    #[ORM\Column]
    public bool $outboundEnabled = true;

    /** Smarthost for outgoing mail ("[smtp.example.org]:587"), empty to deliver directly. */
    #[ORM\Column(length: 254)]
    #[Assert\Regex(pattern: '/^(\[[a-z0-9.-]+\](:\d{1,5})?|[a-z0-9.-]+(:\d{1,5})?)?$/i', message: 'Use host, host:port or [host]:port.')]
    public string $relayHost = '';

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 10000)]
    public int $maxRecipientsPerMessage = 100;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 100000)]
    public int $maxMessagesPerHour = 300;

    #[ORM\Column]
    public bool $greylisting = false;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 30)]
    public int $spamThreshold = 6;

    // ---- Security
    /** Who must use two-step verification. */
    #[ORM\Column(length: 10, options: ['default' => 'optional'])]
    #[Assert\Choice(choices: ['optional', 'admins', 'everyone'])]
    public string $twoFactorPolicy = 'optional';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
