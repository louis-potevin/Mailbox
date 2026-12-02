<?php

declare(strict_types=1);

namespace App\Contacts;

/**
 * Contacts from a spreadsheet: the CSV files Google Contacts, Outlook and
 * most address books export. Columns are found by their names, in English,
 * French, German, Spanish, Italian, Portuguese or Dutch; a line without a valid address is left out.
 */
final class ContactCsv
{
    private const array ADDRESS = ['e-mail 1 - value', 'email 1 - value', 'e-mail address', 'email address', 'e-mail', 'email', 'primary email', 'adresse e-mail', 'adresse de messagerie', 'courriel', 'mail', 'e-mail-adresse', 'dirección de correo electrónico', 'correo electrónico', 'indirizzo posta elettronica', 'indirizzo e-mail', 'endereço de email', 'endereço de e-mail', 'e-mailadres'];
    private const array NAME = ['name', 'display name', 'full name', 'nom complet', 'nom affiché', 'anzeigename', 'nombre completo', 'nome completo', 'volledige naam'];
    private const array FIRST = ['first name', 'given name', 'prénom', 'vorname', 'nombre', 'nome', 'voornaam'];
    private const array LAST = ['last name', 'family name', 'surname', 'nom de famille', 'nom', 'nachname', 'apellidos', 'cognome', 'sobrenome', 'apelido', 'achternaam'];
    private const array ORGANIZATION = ['organization 1 - name', 'organization name', 'organization', 'company', 'société', 'entreprise', 'organisation', 'firma', 'compañía', 'empresa', 'società', 'bedrijf'];
    private const array PHONE = ['phone 1 - value', 'mobile phone', 'primary phone', 'business phone', 'home phone', 'phone', 'téléphone mobile', 'téléphone', 'mobiltelefon', 'telefon', 'teléfono móvil', 'teléfono', 'cellulare', 'telefono', 'telemóvel', 'telefone', 'mobiele telefoon', 'telefoon'];
    private const array NOTES = ['notes', 'note', 'notizen', 'notas', 'notizie', 'notities'];
    private const array GROUPS = ['group membership', 'labels', 'categories', 'catégories', 'kategorien', 'categorías', 'categorie', 'categorias', 'categorieën'];

    /** Whether the text looks like a CSV file of contacts rather than a vCard. */
    public static function looksLikeCsv(string $text): bool
    {
        $first = strtolower(strtok(ltrim($text, "\u{FEFF}\r\n"), "\n") ?: '');

        return !str_contains($first, 'begin:vcard') && 1 === preg_match('/e-?mail|courriel|correo|posta elettronica/', $first) && 1 === preg_match('/[,;\t]/', $first);
    }

    /**
     * @return list<array{address: string, name: string, organization: string, phone: string, notes: string, groups: list<string>}>
     */
    public static function read(string $text): array
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', str_starts_with($text, "\xFF\xFE") ? 'UTF-16LE' : 'Windows-1252');
        }
        $text = str_replace("\u{FEFF}", '', $text);
        $handle = fopen('php://memory', 'r+');
        if (false === $handle) {
            return [];
        }
        fwrite($handle, $text);
        rewind($handle);
        $header = fgets($handle, 65536);
        $delimiter = self::delimiter((string) $header);
        rewind($handle);
        $columns = fgetcsv($handle, 0, $delimiter, '"', '');
        if (!\is_array($columns)) {
            return [];
        }
        $columns = array_map(static fn ($c): string => mb_strtolower(trim((string) $c)), $columns);
        $find = static function (array $names) use ($columns): ?int {
            foreach ($names as $name) {
                $at = array_search($name, $columns, true);
                if (false !== $at) {
                    return (int) $at;
                }
            }

            return null;
        };
        $at = ['address' => $find(self::ADDRESS), 'name' => $find(self::NAME), 'first' => $find(self::FIRST), 'last' => $find(self::LAST), 'organization' => $find(self::ORGANIZATION), 'phone' => $find(self::PHONE), 'notes' => $find(self::NOTES), 'groups' => $find(self::GROUPS)];
        if (null === $at['address']) {
            return [];
        }
        $cards = [];
        while (\count($cards) < 5000 && \is_array($row = fgetcsv($handle, 0, $delimiter, '"', ''))) {
            $cell = static fn (?int $i): string => null === $i ? '' : mb_substr(trim((string) ($row[$i] ?? '')), 0, 2000);
            // Google puts several addresses in one cell, split by " ::: ".
            $address = mb_strtolower(trim(explode(':::', $cell($at['address']))[0]));
            if (false === filter_var($address, \FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $name = $cell($at['name']) ?: trim($cell($at['first']).' '.$cell($at['last']));
            $groups = array_values(array_filter(array_map(
                static fn (string $g): string => trim(ltrim(trim($g), '*')),
                preg_split('/:::|;/', $cell($at['groups'])) ?: [],
            ), static fn (string $g): bool => '' !== $g && 'mycontacts' !== strtolower($g) && 'starred' !== strtolower($g)));
            $cards[] = [
                'address' => $address,
                'name' => mb_substr($name, 0, 200),
                'organization' => mb_substr($cell($at['organization']), 0, 200),
                'phone' => mb_substr(trim(explode(':::', $cell($at['phone']))[0]), 0, 50),
                'notes' => $cell($at['notes']),
                'groups' => \App\Entity\Contact::groupsFrom(implode(', ', $groups)),
            ];
        }
        fclose($handle);

        return $cards;
    }

    private static function delimiter(string $header): string
    {
        $counts = [',' => substr_count($header, ','), ';' => substr_count($header, ';'), "\t" => substr_count($header, "\t")];
        arsort($counts);

        return (string) array_key_first($counts);
    }
}
