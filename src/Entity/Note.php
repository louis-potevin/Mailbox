<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\NoteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** A release note written by the administrators of this instance. */
#[ORM\Entity(repositoryClass: NoteRepository::class)]
#[ORM\Index(columns: ['date'])]
class Note
{
    public const array KINDS = ['new', 'improved', 'fixed', 'important'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    public \DateTimeImmutable $date;

    #[ORM\Column(length: 12)]
    #[Assert\Choice(choices: self::KINDS)]
    public string $kind = 'new';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    public string $titleFr = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $titleEn = '';

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 500)]
    public string $textFr = '';

    #[ORM\Column(length: 500)]
    #[Assert\Length(max: 500)]
    public string $textEn = '';

    public function __construct()
    {
        $this->date = new \DateTimeImmutable('today');
    }
}
