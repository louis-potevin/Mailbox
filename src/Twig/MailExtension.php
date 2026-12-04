<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\InstanceSettings;
use App\Entity\Label;
use App\Entity\MailFilter;
use App\Mail\Address;
use App\Mail\FolderView;
use App\Mail\MessageView;
use App\Mail\SenderCheck;
use App\Mail\TheirTime;
use App\Repository\ContactRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\LabelRepository;
use App\Security\MailUser;
use App\Theme\Theme;
use App\Theme\ThemeCatalog;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Display helpers for the mailbox templates.
 */
final class MailExtension extends AbstractExtension
{
    /** @var array<string, array<string, string>> owner => address => name */
    private array $names = [];

    private const array FOLDER_ICONS = [
        '\\Drafts' => 'lucide:file-pen',
        '\\Sent' => 'lucide:send',
        '\\Archive' => 'lucide:archive',
        '\\Junk' => 'lucide:shield-alert',
        '\\Trash' => 'lucide:trash-2',
    ];

    /** @var array<string, Label>|null */
    private ?array $labels = null;
    private ?InstanceSettings $instance = null;

    public function __construct(
        private readonly Security $security,
        private readonly LabelRepository $labelRepository,
        private readonly ContactRepository $contacts,
        private readonly InstanceSettingsRepository $instanceRepository,
        private readonly TranslatorInterface $translator,
        private readonly ThemeCatalog $themes,
        #[Autowire(env: 'MAILBOX_TIMEZONE')] private readonly string $timezone,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('initials', self::initials(...)),
            new TwigFilter('avatar_hue', self::avatarHue(...)),
            new TwigFilter('mail_date', $this->mailDate(...)),
            new TwigFilter('long_day', $this->longDay(...)),
            new TwigFilter('mail_time', $this->mailTime(...)),
            new TwigFilter('who', $this->who(...)),
            new TwigFilter('file_size', $this->fileSize(...)),
            new TwigFilter('mail_text', self::mailText(...), ['is_safe' => ['html']]),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('dom_id', self::domId(...)),
            new TwigFunction('disguised_sender', static fn (MessageView $m): ?string => SenderCheck::disguised($m->sender())),
            new TwigFunction('lookalike_sender', static fn (MessageView $m): ?string => SenderCheck::lookalike($m->sender())),
            new TwigFunction('answers_elsewhere', static fn (MessageView $m): ?string => SenderCheck::answersElsewhere($m->sender(), $m->replyTo)),
            new TwigFunction('folder_name', $this->folderName(...)),
            new TwigFunction('filter_summary', $this->filterSummary(...)),
            new TwigFunction('theme_choices', $this->themeChoices(...)),
            new TwigFunction('folder_icon', self::folderIcon(...)),
            new TwigFunction('user_labels', $this->userLabels(...)),
            new TwigFunction('labels_of', $this->labelsOf(...)),
            new TwigFunction('instance', $this->instance(...)),
            new TwigFunction('their_time', $this->theirTime(...)),
            new TwigFunction('locales', static fn (): array => \App\Locale\Locales::sorted()),
        ];
    }

    /** The time it is now for the sender, when it differs from ours (see TheirTime). */
    public function theirTime(MessageView $message): ?string
    {
        $theirs = TheirTime::now($message->date, new \DateTimeImmutable(), $this->timezone);

        return null === $theirs ? null : (string) new \IntlDateFormatter($this->translator->getLocale(), \IntlDateFormatter::NONE, \IntlDateFormatter::SHORT, $theirs->getTimezone())->format($theirs);
    }

    /** Identifier of an element, safe whatever the folder is called. */
    public static function domId(string $kind, string $folderPath, ?int $uid = null): string
    {
        return \sprintf('%s-%s%s', $kind, hash('crc32b', $folderPath), null === $uid ? '' : '-'.$uid);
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

    /**
     * Short date for lists: "14:32" today, "Yesterday", "Mon" this week,
     * "28 Nov" this year, "28/11/2025" before.
     */
    /** "1er janvier 2027", as it is written. */
    public function longDay(\DateTimeInterface $date): string
    {
        $locale = $this->translator->getLocale();
        $text = (string) new \IntlDateFormatter($locale, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, $this->timezone)->format($date);

        return 'fr' === $locale ? (string) preg_replace('/^1 /', '1er ', $text) : $text;
    }

    /** 16:05 or 4:05 PM, as the language wants it. */
    public function mailTime(\DateTimeInterface $date): string
    {
        $locale = $this->translator->getLocale();

        return (string) new \IntlDateFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::SHORT, $this->timezone)->format($date);
    }

    /** The name in the message, else the one in the contacts, else the address. */
    public function who(Address $address): string
    {
        if ('' !== $address->name) {
            return $address->name;
        }
        $user = $this->security->getUser();
        if ($user instanceof MailUser && !isset($this->names[$user->dataKey()])) {
            $this->names[$user->dataKey()] = $this->contacts->names($user->dataKey());
        }

        return $user instanceof MailUser ? ($this->names[$user->dataKey()][mb_strtolower($address->address)] ?? $address->address) : $address->address;
    }

    public function mailDate(?\DateTimeInterface $date, ?\DateTimeInterface $now = null): string
    {
        if (null === $date) {
            return '';
        }
        $zone = new \DateTimeZone($this->timezone);
        $local = \DateTimeImmutable::createFromInterface($date)->setTimezone($zone);
        $today = ($now ? \DateTimeImmutable::createFromInterface($now) : new \DateTimeImmutable())->setTimezone($zone)->setTime(0, 0);
        $day = $local->setTime(0, 0);
        $days = (int) $today->diff($day)->format('%r%a');

        return match (true) {
            0 === $days, $days > 0 => $this->mailTime($local),
            -1 === $days => $this->translator->trans('Yesterday'),
            $days > -7 => $this->format($local, 'EEE'),
            $local->format('Y') === $today->format('Y') => $this->format($local, 'd MMM'),
            default => $local->format('d/m/Y'),
        };
    }

    /**
     * A plain-text body as HTML: escaped first, then web and mail addresses
     * become links and quoted lines ("> ...") are set apart.
     */
    public static function mailText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $html = '';
        $quote = false;
        foreach (explode("\n", $text) as $line) {
            $isQuote = str_starts_with(ltrim($line), '>');
            if ($isQuote !== $quote) {
                $html .= $isQuote ? '<blockquote class="quoted">' : '</blockquote>';
                $quote = $isQuote;
            }
            $html .= self::linkify($isQuote ? ltrim(ltrim($line), '> ') : $line)."\n";
        }
        if ($quote) {
            $html .= '</blockquote>';
        }

        return $html;
    }

    /**
     * Splits raw text into links, addresses and plain text, escaping each
     * piece (never runs a pattern over already escaped HTML).
     */
    private static function linkify(string $line): string
    {
        $pieces = preg_split('~(https?://[^\s<>"\']*[^\s<>"\'.,;:!?)\]]|[\w.+-]+@[\w-]+(?:\.[\w-]+)+)~iu', $line, -1, \PREG_SPLIT_DELIM_CAPTURE) ?: [$line];
        $out = '';
        foreach ($pieces as $i => $piece) {
            $safe = htmlspecialchars($piece, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
            if (0 === $i % 2) {
                $out .= $safe;
            } elseif (str_contains($piece, '://')) {
                $out .= \sprintf('<a href="%s" target="_blank" rel="noopener noreferrer nofollow">%s</a>', $safe, $safe);
            } else {
                $out .= \sprintf('<a href="mailto:%s">%s</a>', $safe, $safe);
            }
        }

        return $out;
    }

    public function fileSize(int|float|null $bytes): string
    {
        $bytes = (float) $bytes;
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || 'GB' === $unit) {
                $number = new \NumberFormatter($this->translator->getLocale(), \NumberFormatter::DECIMAL);
                $number->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 'B' !== $unit && $bytes < 10 ? 1 : 0);

                return $number->format($bytes).' '.$this->translator->trans($unit);
            }
            $bytes /= 1024;
        }

        return '';
    }

    private function format(\DateTimeInterface $date, string $pattern): string
    {
        $formatter = new \IntlDateFormatter($this->translator->getLocale(), \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, $this->timezone, null, $pattern);

        return rtrim((string) $formatter->format($date), '.');
    }

    /**
     * Name of a folder: special ones are translated, the others are the
     * user's own words.
     */
    public function folderName(FolderView $folder, bool $full = false): string
    {
        return match (true) {
            $folder->isInbox() => $this->translator->trans('folder.Inbox'),
            null !== $folder->specialUse => $this->translator->trans('folder.'.ltrim($folder->specialUse, '\\')),
            'Snoozed' === $folder->path => $this->translator->trans('folder.Snoozed'),
            default => $full ? $folder->fullName() : $folder->name,
        };
    }

    public function filterSummary(MailFilter $filter): string
    {
        $t = $this->translator;
        $conditions = array_map(static fn (array $c): string => \sprintf('%s %s “%s”', mb_strtolower($t->trans(MailFilter::FIELDS[$c['field']] ?? $c['field'])), $t->trans(MailFilter::OPERATORS[$c['operator']] ?? $c['operator']), $c['value']), $filter->conditions);
        $actions = array_map(static fn (array $a): string => mb_strtolower($t->trans(MailFilter::ACTIONS[$a['type']] ?? $a['type'])).('' !== $a['value'] && 'label' !== $a['type'] ? ' '.$a['value'] : ''), $filter->actions);

        return \sprintf('%s → %s', implode(' '.$t->trans($filter->matchAll ? 'and' : 'or').' ', $conditions), implode(', ', $actions));
    }

    /**
     * @return array<string, list<Theme>> themes the user can choose, by scheme
     */
    public function themeChoices(): array
    {
        $user = $this->security->getUser();
        $choices = ['light' => [], 'dark' => []];
        foreach ($this->themes->available($user instanceof MailUser ? $user->dataKey() : null) as $theme) {
            $choices[$theme->scheme->value][] = $theme;
        }

        return $choices;
    }

    public static function folderIcon(FolderView $folder): string
    {
        if ($folder->isInbox()) {
            return 'lucide:inbox';
        }

        return self::FOLDER_ICONS[(string) $folder->specialUse] ?? 'lucide:folder';
    }

    /**
     * @return list<Label>
     */
    public function userLabels(): array
    {
        return array_values($this->labelMap());
    }

    /**
     * Labels matching a message's IMAP keywords.
     *
     * @param list<string> $keywords
     *
     * @return list<Label>
     */
    public function labelsOf(array $keywords): array
    {
        $map = $this->labelMap();

        return array_values(array_filter(array_map(static fn (string $k) => $map[$k] ?? null, $keywords)));
    }

    public function instance(): InstanceSettings
    {
        return $this->instance ??= $this->instanceRepository->current();
    }

    /**
     * @return array<string, Label>
     */
    private function labelMap(): array
    {
        if (null === $this->labels) {
            $user = $this->security->getUser();
            $this->labels = $user instanceof MailUser ? $this->labelRepository->byKeyword($user->dataKey()) : [];
        }

        return $this->labels;
    }
}
