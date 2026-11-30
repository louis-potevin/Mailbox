<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Random key protecting what an account keeps secret here, wrapped with the
 * account's password: see App\Security\AccountKeys.
 */
#[ORM\Entity]
class AccountKey
{
    #[ORM\Id, ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 64)]
    public string $salt = '';

    #[ORM\Column(type: Types::TEXT)]
    public string $wrapped = '';

    public function __construct(string $owner)
    {
        $this->owner = mb_strtolower($owner);
    }
}
