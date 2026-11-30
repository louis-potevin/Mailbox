<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\WebSessionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A browser signed in to the web application. Ending it signs it out.
 */
#[ORM\Entity(repositoryClass: WebSessionRepository::class)]
#[ORM\Index(columns: ['owner'])]
class WebSession
{
    /** Digest of the identifier kept in the session. */
    #[ORM\Id, ORM\Column(length: 64)]
    public string $id;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 45)]
    public string $ip;

    #[ORM\Column(length: 400)]
    public string $userAgent;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $seenAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $endedAt = null;

    public function __construct(string $id, string $owner, string $ip, string $userAgent)
    {
        $this->id = hash('sha256', $id);
        $this->owner = mb_strtolower($owner);
        $this->ip = $ip;
        $this->userAgent = mb_substr(mb_scrub($userAgent), 0, 400);
        $this->createdAt = $this->seenAt = new \DateTimeImmutable();
    }

    /** Its password on the mail server. */
    public function passwordId(): string
    {
        return 'web'.substr($this->id, 0, 24);
    }

    public function isOpen(): bool
    {
        return null === $this->endedAt;
    }

    /** "Firefox, Linux" */
    public function device(): string
    {
        return self::describe($this->userAgent);
    }

    public static function describe(string $userAgent): string
    {
        $find = static function (array $names, string $in): string {
            foreach ($names as $pattern => $name) {
                if (str_contains($in, $pattern)) {
                    return $name;
                }
            }

            return '';
        };
        $browser = $find(['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Vivaldi' => 'Vivaldi', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari', 'curl/' => 'curl'], $userAgent);
        $system = $find(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux'], $userAgent);

        return implode(', ', array_filter([$browser, $system])) ?: 'Unknown device';
    }
}
