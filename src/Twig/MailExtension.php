<?php

declare(strict_types=1);

namespace App\Twig;

use App\Mail\FolderView;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Small display helpers for the mailbox templates.
 */
final class MailExtension extends AbstractExtension
{
    private const FOLDER_ICONS = [
        '\\Drafts' => 'lucide:file-pen',
        '\\Sent' => 'lucide:send',
        '\\Archive' => 'lucide:archive',
        '\\Junk' => 'lucide:shield-alert',
        '\\Trash' => 'lucide:trash-2',
    ];

    public function getFilters(): array
    {
        return [
            new TwigFilter('initials', self::initials(...)),
            new TwigFilter('avatar_hue', self::avatarHue(...)),
        ];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('folder_icon', self::folderIcon(...))];
    }

    /**
     * "Alice Martin" → "AM", "bob@example.org" → "B".
     */
    public static function initials(string $nameOrAddress): string
    {
        $name = trim(preg_replace('/@.*$/', '', $nameOrAddress) ?? '');
        $words = preg_split('/[\s._-]+/u', $name, -1, \PREG_SPLIT_NO_EMPTY) ?: ['?'];
        $letters = mb_substr($words[0], 0, 1);
        if (\count($words) > 1 && str_contains($nameOrAddress, ' ')) {
            $letters .= mb_substr(end($words), 0, 1);
        }

        return mb_strtoupper($letters);
    }

    /**
     * One of twelve avatar colours (0-11), stable for an address: the same
     * person keeps the same colour everywhere. A class of colours rather than
     * an inline style keeps a strict Content Security Policy possible.
     */
    public static function avatarHue(string $address): int
    {
        return crc32(mb_strtolower($address)) % 12;
    }

    public static function folderIcon(FolderView $folder): string
    {
        if ($folder->isInbox()) {
            return 'lucide:inbox';
        }

        return self::FOLDER_ICONS[$folder->specialUse] ?? 'lucide:folder';
    }
}
