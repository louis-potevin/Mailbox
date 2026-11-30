<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AccountDeletionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An account its owner asked to delete. Until the date, signing in offers to
 * keep it; after it, app:maintenance deletes everything.
 */
#[ORM\Entity(repositoryClass: AccountDeletionRepository::class)]
class AccountDeletion
{
    #[ORM\Id, ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $requestedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $purgeAt;

    public function __construct(string $owner, \DateTimeImmutable $purgeAt)
    {
        $this->owner = mb_strtolower($owner);
        $this->requestedAt = new \DateTimeImmutable();
        $this->purgeAt = $purgeAt;
    }
}
