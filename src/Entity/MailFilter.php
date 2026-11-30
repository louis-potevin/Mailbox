<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MailFilterRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A rule applied to incoming mail. Stored here, compiled to a Sieve script
 * that the mail server runs at delivery.
 */
#[ORM\Entity(repositoryClass: MailFilterRepository::class)]
class MailFilter
{
    public const FIELDS = ['from' => 'Sender', 'to' => 'Recipient', 'subject' => 'Subject', 'body' => 'Body', 'size' => 'Size (KB)'];
    public const OPERATORS = ['contains' => 'contains', 'not-contains' => 'does not contain', 'is' => 'is', 'starts' => 'starts with', 'ends' => 'ends with', 'over' => 'is larger than', 'under' => 'is smaller than'];
    public const ACTIONS = ['move' => 'Move to folder', 'label' => 'Apply label', 'read' => 'Mark as read', 'star' => 'Star', 'forward' => 'Forward to', 'discard' => 'Delete'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Give the filter a name.'), Assert\Length(max: 80)]
    public string $name = '';

    #[ORM\Column]
    public bool $enabled = true;

    /** true: all conditions must match; false: any of them. */
    #[ORM\Column]
    public bool $matchAll = true;

    /** @var list<array{field: string, operator: string, value: string}> */
    #[ORM\Column(type: Types::JSON)]
    #[Assert\Count(min: 1, minMessage: 'Add at least one condition.')]
    public array $conditions = [];

    /** @var list<array{type: string, value: string}> */
    #[ORM\Column(type: Types::JSON)]
    #[Assert\Count(min: 1, minMessage: 'Add at least one action.')]
    public array $actions = [];

    /** Do not run the following filters on a matching message. */
    #[ORM\Column]
    public bool $stop = false;

    #[ORM\Column]
    public int $position = 0;

    public function __construct(string $owner)
    {
        $this->owner = mb_strtolower($owner);
    }

    /** Human summary: "If sender contains "@shop.example", move to Shopping". */
    public function summary(): string
    {
        $conditions = array_map(
            static fn (array $c): string => \sprintf('%s %s "%s"', mb_strtolower(self::FIELDS[$c['field']] ?? $c['field']), self::OPERATORS[$c['operator']] ?? $c['operator'], $c['value']),
            $this->conditions,
        );
        $actions = array_map(
            static fn (array $a): string => mb_strtolower(self::ACTIONS[$a['type']] ?? $a['type']).('' !== $a['value'] ? ' '.$a['value'] : ''),
            $this->actions,
        );

        return \sprintf('If %s: %s', implode($this->matchAll ? ' and ' : ' or ', $conditions), implode(', ', $actions));
    }
}
