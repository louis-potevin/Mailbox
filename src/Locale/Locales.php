<?php

declare(strict_types=1);

namespace App\Locale;

/**
 * Languages of the interface, each named in its own language. English is
 * the source: a text missing from a translation is shown in English. Help
 * pages and legal texts exist in English and French; the other languages
 * show them in English.
 */
final class Locales
{
    /** Route requirement for the addresses per language (/de/docs). Keep in step with NAMES and config/packages/security.yaml. */
    public const string PATTERN = 'en|fr|de|es|it|pt|nl|pl|uk|ja|sv|da|nb|fi|cs|tr|zh|ko|ru|ro|hu|el|id|vi|ar|he|fa';

    public const array NAMES = [
        'en' => 'English',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'es' => 'Español',
        'it' => 'Italiano',
        'pt' => 'Português',
        'nl' => 'Nederlands',
        'pl' => 'Polski',
        'uk' => 'Українська',
        'ja' => '日本語',
        'sv' => 'Svenska',
        'da' => 'Dansk',
        'nb' => 'Norsk bokmål',
        'fi' => 'Suomi',
        'cs' => 'Čeština',
        'tr' => 'Türkçe',
        'zh' => '简体中文',
        'ko' => '한국어',
        'ru' => 'Русский',
        'ro' => 'Română',
        'hu' => 'Magyar',
        'el' => 'Ελληνικά',
        'id' => 'Bahasa Indonesia',
        'vi' => 'Tiếng Việt',
        'ar' => 'العربية',
        'he' => 'עברית',
        'fa' => 'فارسی',
    ];

    public const array CODES = ['en', 'fr', 'de', 'es', 'it', 'pt', 'nl', 'pl', 'uk', 'ja', 'sv', 'da', 'nb', 'fi', 'cs', 'tr', 'zh', 'ko', 'ru', 'ro', 'hu', 'el', 'id', 'vi', 'ar', 'he', 'fa'];

    /** Locale used for the Open Graph tags. */
    public const array REGIONS = ['en' => 'en_US', 'fr' => 'fr_FR', 'de' => 'de_DE', 'es' => 'es_ES', 'it' => 'it_IT', 'pt' => 'pt_PT', 'nl' => 'nl_NL', 'pl' => 'pl_PL', 'uk' => 'uk_UA', 'ja' => 'ja_JP', 'sv' => 'sv_SE', 'da' => 'da_DK', 'nb' => 'nb_NO', 'fi' => 'fi_FI', 'cs' => 'cs_CZ', 'tr' => 'tr_TR', 'zh' => 'zh_CN', 'ko' => 'ko_KR', 'ru' => 'ru_RU', 'ro' => 'ro_RO', 'hu' => 'hu_HU', 'el' => 'el_GR', 'id' => 'id_ID', 'vi' => 'vi_VN', 'ar' => 'ar_EG', 'he' => 'he_IL', 'fa' => 'fa_IR'];

    /** Languages whose written pages (help, legal) exist; the others read English. */
    public const array WRITTEN = ['en', 'fr'];

    /**
     * The languages by their own names, in the order a reader looks for
     * them: Latin script first, alphabetically, then the other scripts.
     *
     * @return array<string, string>
     */
    public static function sorted(): array
    {
        $names = self::NAMES;
        $collator = new \Collator('root');
        uksort($names, static function (string $a, string $b) use ($names, $collator): int {
            $latin = static fn (string $name): bool => 1 === preg_match('/^\p{Latin}/u', $name);

            return $latin($names[$b]) <=> $latin($names[$a]) ?: (int) $collator->compare($names[$a], $names[$b]);
        });

        return $names;
    }

    /** Languages written from right to left. */
    public const array RTL = ['ar', 'he', 'fa'];

    public static function written(string $locale): string
    {
        return \in_array($locale, self::WRITTEN, true) ? $locale : 'en';
    }
}
