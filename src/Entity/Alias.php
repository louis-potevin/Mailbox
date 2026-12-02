<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AliasRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Another address of an account, on the domain of this service. */
#[ORM\Entity(repositoryClass: AliasRepository::class)]
#[ORM\Index(columns: ['owner'])]
class Alias
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    /** Signs what is written from this address; empty: the account's own. */
    #[ORM\Column(type: Types::TEXT, options: ['default' => ''])]
    public string $signature = '';

    public function __construct(
        #[ORM\Column(length: 254)] public string $owner,
        #[ORM\Column(length: 254, unique: true)] public string $address,
        #[ORM\Column(length: 80)] public string $note = '',
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }
}
