<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LabelRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A coloured label. Messages carry it as an IMAP keyword ($label_xxxxxxxx),
 * so labels survive on the server and are visible to other clients; only
 * the name and colour live here.
 */
#[ORM\Entity(repositoryClass: LabelRepository::class)]
#[ORM\UniqueConstraint(columns: ['owner', 'name'])]
class Label
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank(message: 'Give the label a name.'), Assert\Length(max: 40)]
    public string $name = '';

    /** One of the twelve hues of the palette (0-11). */
    #[ORM\Column]
    #[Assert\Range(min: 0, max: 11)]
    public int $hue = 7;

    #[ORM\Column(length: 20, unique: false)]
    public string $keyword;

    #[ORM\Column]
    public int $position = 0;

    public function __construct(string $owner)
    {
        $this->owner = mb_strtolower($owner);
        $this->keyword = '$label_'.bin2hex(random_bytes(4));
    }
}
