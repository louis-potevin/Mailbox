<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserSettingsRepository;
use App\Theme\BuiltinThemes;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Preferences of one mailbox, keyed by its address.
 */
#[ORM\Entity(repositoryClass: UserSettingsRepository::class)]
class UserSettings
{
    public const COLOR_MODES = ['system', 'light', 'dark'];
    public const DENSITIES = ['compact', 'comfortable', 'spacious'];
    public const READING_PANES = ['right', 'bottom', 'off'];
    public const TEXT_SIZES = ['small', 'normal', 'large', 'larger'];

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

    #[ORM\Column(length: 8, options: ['default' => 'normal'])]
    private string $textSize = 'normal';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public const LANGUAGES = ['auto', ...\App\Locale\Locales::CODES];

    /** "auto" follows the browser. */
    #[ORM\Column(length: 5, options: ['default' => 'auto'])]
    #[Assert\Choice(choices: self::LANGUAGES)]
    public string $language = 'auto';

    // ---- Account and writing (public: validated by the Validator)

    /** Name shown to recipients ("Alice Martin <alice@…>"). */
    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $displayName = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\Length(max: 4000)]
    public string $signature = '';

    #[ORM\Column]
    public bool $signatureOnReplies = true;

    /** Seconds during which a sent message can be cancelled (0: off). */
    #[ORM\Column]
    #[Assert\Choice(choices: [0, 5, 10, 20, 30])]
    public int $undoSendSeconds = 10;

    /** "reply" or "reply-all": the default of the R key and the button. */
    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: ['reply', 'reply-all'])]
    public string $defaultReply = 'reply';

    // ---- Reading

    #[ORM\Column]
    public bool $showPreview = true;

    #[ORM\Column]
    public bool $conversationView = true;

    #[ORM\Column]
    public bool $keyboardShortcuts = true;

    /** When the recovery key of the messages was last created. */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $recoveryKeyAt = null;

    /** @var array<string, bool> experimental tools turned on or off by the user */
    #[ORM\Column(type: Types::JSON, options: ['default' => '{}'])]
    public array $beta = [];

    /** Date of the last release notes read. */
    #[ORM\Column(length: 20, options: ['default' => ''])]
    public string $newsSeen = '';

    /** Whether the first steps were done, or put away. */
    #[ORM\Column(options: ['default' => true])]
    public bool $welcomed = true;

    /** Terms of use accepted when registering. */
    #[ORM\Column(length: 10, options: ['default' => ''])]
    public string $termsVersion = '';

    public const array PAGE_SIZES = [25, 50, 100, 200];

    /** Lines per page of the message list. */
    #[ORM\Column(options: ['default' => 50])]
    public int $pageSize = 50;

    #[ORM\Column(options: ['default' => false])]
    public bool $desktopNotifications = false;

    /** Notifications only for messages from one's contacts. */
    #[ORM\Column(options: ['default' => false])]
    public bool $notifyContactsOnly = false;

    /** The decoration and banner of special events (Christmas, Halloween…). */
    #[ORM\Column(options: ['default' => true])]
    public bool $seasonalDecor = true;

    /** Ask before deleting for good. */
    #[ORM\Column]
    public bool $confirmDelete = true;

    /** "always" (on open), "never" (manual). */
    #[ORM\Column(length: 8)]
    #[Assert\Choice(choices: ['always', 'never'])]
    public string $markAsRead = 'always';

    /** Load remote images without asking, for every message. */
    #[ORM\Column]
    public bool $alwaysShowImages = false;

    /** @var list<string> senders whose remote images load without asking (lowercase addresses) */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    public array $imageSenders = [];

    public const int IMAGE_SENDERS = 500;

    /** @var list<array{id: string, subject: string}> conversations whose new messages skip Inbox */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    public array $mutedThreads = [];

    public const int MUTED_THREADS = 300;

    /** @var list<string> searches kept in the side bar, as typed */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    public array $savedSearches = [];

    public const int SAVED_SEARCHES = 20;

    /** Keeps the search, or forgets it when it was kept; true when kept now. */
    public function toggleSearch(string $query): bool
    {
        $query = mb_substr(trim($query), 0, 200);
        if (\in_array($query, $this->savedSearches, true)) {
            $this->savedSearches = array_values(array_diff($this->savedSearches, [$query]));

            return false;
        }
        $this->savedSearches = \array_slice([...$this->savedSearches, $query], -self::SAVED_SEARCHES);

        return true;
    }

    public function isMuted(string $root): bool
    {
        return \in_array($root, array_column($this->mutedThreads, 'id'), true);
    }

    public function trustsImagesOf(?string $address): bool
    {
        return null !== $address && \in_array(mb_strtolower($address), $this->imageSenders, true);
    }

    // ---- Vacation responder (compiled to Sieve by the mail server agent)

    #[ORM\Column]
    public bool $vacationEnabled = false;

    #[ORM\Column(length: 200)]
    #[Assert\Length(max: 200)]
    public string $vacationSubject = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\Length(max: 4000)]
    public string $vacationBody = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $vacationStart = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $vacationEnd = null;

    #[ORM\Column]
    public bool $vacationContactsOnly = false;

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

    public function getTextSize(): string
    {
        return $this->textSize;
    }

    public function setTextSize(string $size): void
    {
        $this->textSize = \in_array($size, self::TEXT_SIZES, true) ? $size : 'normal';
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

    #[Assert\Callback]
    public function checkVacation(ExecutionContextInterface $context): void
    {
        if (null !== $this->vacationStart && null !== $this->vacationEnd && $this->vacationEnd < $this->vacationStart) {
            $context->buildViolation('The end date must come after the start date.')->atPath('vacationEnd')->addViolation();
        }
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /** For a new space: how things look and work, not who one is. */
    public function inheritFrom(self $other): void
    {
        foreach (['language', 'colorMode', 'lightTheme', 'darkTheme', 'density', 'textSize', 'readingPane', 'conversationView', 'showPreview', 'markAsRead', 'alwaysShowImages', 'confirmDelete', 'seasonalDecor', 'keyboardShortcuts', 'desktopNotifications', 'notifyContactsOnly', 'pageSize', 'undoSendSeconds', 'defaultReply'] as $property) {
            if (property_exists($this, $property)) {
                $this->{$property} = $other->{$property};
            }
        }
    }
}
