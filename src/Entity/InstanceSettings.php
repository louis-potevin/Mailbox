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
    #[Assert\Range(min: 1, max: 15)]
    public int $spamThreshold = 6;

    // ---- Security
    /** Who must use two-step verification. */
    #[ORM\Column(length: 10, options: ['default' => 'optional'])]
    #[Assert\Choice(choices: ['optional', 'admins', 'everyone'])]
    public string $twoFactorPolicy = 'optional';

    // ---- Access
    /** Who can create an account: nobody, people with a link, everyone. */
    #[ORM\Column(length: 10, options: ['default' => 'closed'])]
    #[Assert\Choice(choices: ['closed', 'invite', 'open'])]
    public string $registration = 'closed';

    /** Presentation page for visitors; without it they get the sign-in page. */
    #[ORM\Column(options: ['default' => true])]
    public bool $homePage = true;

    /** Whether search engines may list the public pages. */
    #[ORM\Column(options: ['default' => true])]
    public bool $indexable = true;

    /** Plans and their limits; without them, every account can do everything. */
    #[ORM\Column(options: ['default' => false])]
    public bool $plansEnabled = false;

    /** The Advent calendar opens its doors from 1 to 25 December (Paris time). */
    #[ORM\Column(options: ['default' => false])]
    public bool $adventEnabled = false;

    #[ORM\Column(length: 3, options: ['default' => 'EUR'])]
    #[Assert\Currency]
    public string $currency = 'EUR';

    // ---- Who runs the service (legal pages)
    #[ORM\Column(length: 120, options: ['default' => ''])]
    #[Assert\Length(max: 120)]
    public string $operatorName = '';

    /** "SARL au capital de 1 000 €, RCS Paris 123 456 789, TVA FR…" */
    #[ORM\Column(length: 300, options: ['default' => ''])]
    #[Assert\Length(max: 300)]
    public string $operatorStatus = '';

    #[ORM\Column(length: 300, options: ['default' => ''])]
    #[Assert\Length(max: 300)]
    public string $operatorAddress = '';

    #[ORM\Column(length: 40, options: ['default' => ''])]
    #[Assert\Length(max: 40)]
    public string $operatorPhone = '';

    #[ORM\Column(length: 120, options: ['default' => ''])]
    #[Assert\Length(max: 120)]
    public string $publicationDirector = '';

    /** Name, address and phone of the host. */
    #[ORM\Column(length: 300, options: ['default' => ''])]
    #[Assert\Length(max: 300)]
    public string $hostingProvider = '';

    /** Consumer mediator: name and website. */
    #[ORM\Column(length: 300, options: ['default' => ''])]
    #[Assert\Length(max: 300)]
    public string $mediator = '';

    #[ORM\Column(length: 120, options: ['default' => ''])]
    #[Assert\Length(max: 120)]
    public string $governingLaw = '';

    /** API and MCP server. */
    #[ORM\Column(options: ['default' => true])]
    public bool $apiEnabled = true;

    /** Requests per account. */
    #[ORM\Column(options: ['default' => 120])]
    #[Assert\Range(min: 10, max: 10000)]
    public int $apiPerMinute = 120;

    #[ORM\Column(options: ['default' => 3000])]
    #[Assert\Range(min: 10, max: 10000000)]
    public int $apiPerHour = 3000;

    #[ORM\Column(options: ['default' => 300000])]
    #[Assert\Range(min: 100, max: 1000000000)]
    public int $apiPerMonth = 300000;

    /** Show the release notes of the software itself. */
    #[ORM\Column(options: ['default' => true])]
    public bool $productNews = true;

    /** @var array<string, string> experimental tool => off, opt-in, on */
    #[ORM\Column(type: Types::JSON, options: ['default' => '{}'])]
    public array $beta = [];

    #[ORM\Column(options: ['default' => 20000])]
    #[Assert\Range(min: 100, max: 10000000)]
    public int $apiPerDay = 20000;

    /** Logo shown instead of the envelope: PNG, WebP or JPEG, base64. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $logo = null;

    #[ORM\Column(length: 20, options: ['default' => ''])]
    public string $logoType = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $updatedAt;

    public function logoVersion(): string
    {
        return null === $this->logo ? '' : substr(hash('xxh128', $this->logo), 0, 12);
    }

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
