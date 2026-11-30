<?php

declare(strict_types=1);

namespace App\Documentation;

use App\Contacts\Suggestions;

/**
 * Finds sections of the documentation: whatever the accents, the endings and
 * small typing mistakes, the headings counting most.
 */
final class Search
{
    private const array STOP = ['le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'et', 'ou', 'a', 'au', 'aux', 'en', 'je', 'mon', 'ma', 'mes', 'me', 'ne', 'pas', 'plus', 'que', 'qui', 'est', 'ce', 'sur', 'pour', 'dans', 'comment', 'peux', 'puis', 'the', 'an', 'of', 'to', 'in', 'on', 'is', 'it', 'my', 'i', 'and', 'or', 'how', 'do', 'can', 'not', 'for', 'with', 'what', 'why', 'cannot', 'does', 'veux', 'voudrais', 'faire', 'fait', 'sont', 'ils', 'elles', 'vos', 'votre', 'tous', 'tout', 'toutes', 'ai', 'want', 'all', 'are', 'mails', 'mail', 'email', 'emails', 's', 'l', 'd', 'n', 'j', 't', 'm', 'c', 'qu'];

    /** Words people use for what the documentation calls otherwise. */
    private const array SYNONYMS = [
        '2fa' => ['double', 'authentification', 'verification'], 'a2f' => ['double', 'authentification'], 'mfa' => ['verification', 'authentification'], 'otp' => ['code'],
        'mdp' => ['mot', 'passe'], 'motdepasse' => ['passe'], 'pwd' => ['password'], 'pass' => ['passe', 'password'], 'spam' => ['indesirable', 'junk'], 'indesirables' => ['spam'], 'junk' => ['spam'],
        'poubelle' => ['corbeille'], 'bin' => ['trash'], 'pj' => ['piece', 'jointe'], 'fichier' => ['piece', 'jointe'], 'file' => ['attachment'],
        'importer' => ['transfert', 'transferer', 'import'], 'migrer' => ['transferer', 'demenagement'], 'migrate' => ['transfer'], 'import' => ['transfer', 'importer'],
        'payer' => ['paiement', 'offre', 'abonner'], 'prix' => ['offre', 'paiement'], 'price' => ['plan', 'payment'], 'facture' => ['factures', 'paiement'], 'invoice' => ['invoices', 'payment'], 'rembourser' => ['retracter', 'rembourse'], 'refund' => ['withdraw', 'refunded'],
        'connexion' => ['connecter'], 'login' => ['connecter', 'sign'], 'signin' => ['sign'], 'connecter' => ['connexion'], 'pirate' => ['connexion', 'vole'], 'hacked' => ['sign', 'recognise'],
        'vacances' => ['automatique', 'absence', 'reponse'], 'absence' => ['automatique', 'reponse'], 'vacation' => ['automatic', 'reply'], 'holiday' => ['automatic', 'reply'],
        'anciens' => ['transfert', 'copie'], 'recuperer' => ['transfert', 'recuperation'], 'old' => ['transfer'], 'ramener' => ['transferer'], 'demenager' => ['transferer'],
        'sauvegarder' => ['exporter', 'export', 'donnees'], 'sauvegarde' => ['export'], 'telecharger' => ['export'], 'backup' => ['export'], 'download' => ['export'],
        'lus' => ['chiffrement'], 'lire' => ['lecture'], 'espionner' => ['chiffrement'], 'prive' => ['chiffrement'], 'private' => ['encryption'], 'vider' => ['corbeille', 'nettoyer'], 'empty' => ['trash'],
        'telephone' => ['logiciel'], 'android' => ['logiciel', 'program'], 'empreinte' => ['acces'], 'fingerprint' => ['passkeys'], 'passkey' => ['acces'],
        'theme' => ['apparence', 'appearance'], 'sombre' => ['theme', 'apparence'], 'dark' => ['theme', 'appearance'], 'outlook' => ['fournisseur', 'provider', 'logiciel', 'program'], 'thunderbird' => ['logiciel', 'program'], 'iphone' => ['logiciel', 'telephone', 'program'],
        'supprimer' => ['corbeille', 'suppression'], 'delete' => ['trash'], 'lent' => ['lent', 'affiche'], 'stockage' => ['espace', 'place', 'pleine'], 'storage' => ['space', 'full'],
    ];

    /** For those who program or run the service: after the answers for everyone. */
    private const array TECHNICAL = ['api', 'guides', 'reference', 'errors', 'oauth', 'mcp', 'changelog', 'hosting', 'administration', 'dns', 'maintenance'];
    private const array TECHNICAL_WORDS = ['api', 'token', 'jeton', 'oauth', 'mcp', 'curl', 'python', 'openapi', 'webhook', 'docker', 'dns', 'dkim', 'spf', 'dmarc', 'sdk', 'json', '429', '401', '403', '422', 'idempotency', 'installer', 'install', 'serveur', 'server', 'administrateur', 'administrator'];

    /**
     * @return list<string>
     */
    public static function words(string $query): array
    {
        $words = preg_split('/[^a-z0-9]+/', Suggestions::fold(mb_substr($query, 0, 200)), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $kept = array_values(array_unique(array_filter($words, static fn (string $w): bool => !\in_array($w, self::STOP, true))));

        return \array_slice([] === $kept ? $words : $kept, 0, 8);
    }

    /**
     * @param list<array{page: string, title: string, section: string, id: string, text: string}> $sections
     * @param list<string>                                                                        $words
     *
     * @return list<array{page: string, title: string, section: string, id: string, text: string}>
     */
    public static function find(array $sections, array $words, int $limit): array
    {
        $scores = [];
        foreach ($sections as $i => $section) {
            $title = self::split($section['title']);
            $heading = self::split($section['section']);
            $body = self::split($section['text']);
            $score = 0.0;
            $found = 0;
            foreach ($words as $word) {
                $best = max(8 * self::rate($word, $heading), 5 * self::rate($word, $title), min(4, 1 + log(1 + self::count($word, $body))) * self::rate($word, $body));
                foreach (self::SYNONYMS[$word] ?? [] as $other) {
                    $best = max($best, 5 * self::rate($other, $heading), 3 * self::rate($other, $title), 1.2 * self::rate($other, $body));
                }
                $score += $best;
                $found += $best > 0 ? 1 : 0;
            }
            if ($found > 0) {
                // Sections with every word before those with one, often.
                $technical = \in_array($section['page'], self::TECHNICAL, true) && [] === array_intersect($words, self::TECHNICAL_WORDS);
                $scores[$i] = $score * ($found / \count($words)) ** 2 * ($technical ? 0.35 : 1);
            }
        }
        arsort($scores);
        $best = [] === $scores ? 0 : max($scores);
        $results = [];
        foreach (\array_slice($scores, 0, $limit, true) as $i => $score) {
            if ($score < $best * 0.2) {
                break;
            }
            $results[] = ['text' => self::excerpt($sections[$i]['text'], $words)] + $sections[$i];
        }

        return $results;
    }

    /**
     * How well a word is there: 1 as such, less by its beginning or with a
     * small mistake.
     *
     * @param array<string, int> $words
     */
    private static function rate(string $word, array $words): float
    {
        if (isset($words[$word])) {
            return 1;
        }
        $length = \strlen($word);
        $best = 0.0;
        foreach ($words as $other => $n) {
            $other = (string) $other;
            $size = \strlen($other);
            if ($length >= 3 && $size >= 3 && (str_starts_with($other, $word) || ($size >= 4 && $size > 0.6 * $length && str_starts_with($word, $other)))) {
                $best = max($best, 0.8 - 0.04 * min(8, abs($size - $length)));
            } elseif ($length >= 5 && $best < 0.5 && abs($size - $length) <= 2 && $other[0] === $word[0] && levenshtein($word, $other) <= ($length >= 8 ? 2 : 1)) {
                $best = 0.5;
            }
        }

        return $best;
    }

    /**
     * @param array<string, int> $words
     */
    private static function count(string $word, array $words): int
    {
        return $words[$word] ?? 0;
    }

    /**
     * @return array<string, int>
     */
    private static function split(string $text): array
    {
        return array_count_values(preg_split('/[^a-z0-9]+/', Suggestions::fold($text), -1, \PREG_SPLIT_NO_EMPTY) ?: []);
    }

    /**
     * @param list<string> $words
     */
    private static function excerpt(string $text, array $words): string
    {
        $folded = Suggestions::fold($text);
        $at = 0;
        foreach ($words as $word) {
            $found = strpos($folded, substr($word, 0, 6));
            if (false !== $found) {
                $at = max(0, $found - 60);
                break;
            }
        }
        $excerpt = mb_substr($text, $at, 180);

        return ($at > 0 ? '…' : '').trim($excerpt).(mb_strlen($text) > $at + 180 ? '…' : '');
    }
}
