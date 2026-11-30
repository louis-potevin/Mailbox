<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AppPasswordRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A password for one mail application. The mail server keeps its digest; the
 * password itself is shown once and kept nowhere.
 */
#[ORM\Entity(repositoryClass: AppPasswordRepository::class)]
#[ORM\Index(columns: ['owner'])]
class AppPassword
{
    public const array USAGES = ['all', 'imap', 'smtp'];

    #[ORM\Id, ORM\Column(length: 40)]
    public string $id;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 80)]
    public string $name;

    #[ORM\Column(name: 'usage_type', length: 8)]
    public string $usage;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    public function __construct(string $owner, string $name, string $usage)
    {
        $this->id = bin2hex(random_bytes(10));
        $this->owner = mb_strtolower($owner);
        $this->name = $name;
        $this->usage = $usage;
        $this->createdAt = new \DateTimeImmutable();
    }
}
