<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RetiredAddressRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An address that was used once. Nobody can register it again: they would
 * receive the previous owner's mail, and their password resets elsewhere.
 * Kept as a keyed digest, so the list does not name anyone.
 */
#[ORM\Entity(repositoryClass: RetiredAddressRepository::class)]
class RetiredAddress
{
    #[ORM\Id, ORM\Column(length: 64)]
    public string $digest;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $at;

    public function __construct(string $digest)
    {
        $this->digest = $digest;
        $this->at = new \DateTimeImmutable();
    }
}
