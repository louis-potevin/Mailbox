<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CustomThemeRepository;
use App\Theme\Scheme;
use App\Theme\Theme;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A theme made in the theme editor: private to its owner, or shared with
 * everyone on the instance.
 */
#[ORM\Entity(repositoryClass: CustomThemeRepository::class)]
class CustomTheme
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60)]
    private string $name;

    #[ORM\Column(length: 5, enumType: Scheme::class)]
    private Scheme $scheme;

    /** @var array<string, string> token => value, validated when turned into a Theme */
    #[ORM\Column(type: Types::JSON)]
    private array $tokens;

    /** Address of the author; null for themes provided by the instance. */
    #[ORM\Column(length: 254, nullable: true)]
    private ?string $owner;

    #[ORM\Column]
    private bool $shared = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /**
     * @param array<string, string> $tokens
     */
    public function __construct(string $name, Scheme $scheme, array $tokens, ?string $owner)
    {
        $this->owner = null === $owner ? null : mb_strtolower($owner);
        $this->update($name, $scheme, $tokens);
    }

    /**
     * @param array<string, string> $tokens
     */
    public function update(string $name, Scheme $scheme, array $tokens): void
    {
        $this->name = mb_substr(trim($name), 0, 60) ?: 'Untitled';
        $this->scheme = $scheme;
        // Keep only valid values; the theme is complete once built.
        $this->tokens = array_intersect_key(Theme::create('x', 'x', $scheme, $tokens)->tokens, $tokens);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** Identifier used in settings, next to the built-in ids. */
    public function themeId(): string
    {
        return 'custom-'.$this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getScheme(): Scheme
    {
        return $this->scheme;
    }

    /**
     * @return array<string, string>
     */
    public function getTokens(): array
    {
        return $this->tokens;
    }

    public function getOwner(): ?string
    {
        return $this->owner;
    }

    public function isShared(): bool
    {
        return $this->shared;
    }

    public function setShared(bool $shared): void
    {
        $this->shared = $shared;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function toTheme(): Theme
    {
        return Theme::create($this->themeId(), $this->name, $this->scheme, $this->tokens);
    }
}
