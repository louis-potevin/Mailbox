<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReplyTemplateRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A text written once and put into messages in one click: directions, an
 * answer given every week, a polite no.
 */
#[ORM\Entity(repositoryClass: ReplyTemplateRepository::class)]
#[ORM\Index(columns: ['owner'])]
class ReplyTemplate
{
    public const int LIMIT = 100;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Give the template a name.'), Assert\Length(max: 80)]
    public string $name = '';

    /** Subject put in when the message has none yet; may stay empty. */
    #[ORM\Column(length: 300, options: ['default' => ''])]
    #[Assert\Length(max: 300)]
    public string $subject = '';

    /** HTML from the editor, cleaned before it is stored. */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Write the text of the template.'), Assert\Length(max: 100000)]
    public string $html = '';

    #[ORM\Column]
    public \DateTimeImmutable $updatedAt;

    public function __construct(string $owner)
    {
        $this->owner = mb_strtolower($owner);
        $this->updatedAt = new \DateTimeImmutable();
    }
}
