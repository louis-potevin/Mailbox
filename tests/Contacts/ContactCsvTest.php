<?php

declare(strict_types=1);

namespace App\Tests\Contacts;

use App\Contacts\ContactCsv;
use PHPUnit\Framework\TestCase;

final class ContactCsvTest extends TestCase
{
    public function testGoogleContactsExport(): void
    {
        $csv = "\u{FEFF}First Name,Middle Name,Last Name,Organization Name,Labels,E-mail 1 - Label,E-mail 1 - Value,Phone 1 - Label,Phone 1 - Value,Notes\n"
            ."Léa,,Moreau,Atelier Bleu,* myContacts ::: Famille ::: Vélo,* Home,lea@example.org ::: lea.moreau@work.example,Mobile,+33 6 12 34 56 78,\"Aime le thé, pas le café\"\n"
            .",,,,,,not-an-address,,,\n";

        self::assertTrue(ContactCsv::looksLikeCsv($csv));
        $cards = ContactCsv::read($csv);
        self::assertCount(1, $cards);
        self::assertSame('lea@example.org', $cards[0]['address']);
        self::assertSame('Léa Moreau', $cards[0]['name']);
        self::assertSame('Atelier Bleu', $cards[0]['organization']);
        self::assertSame('+33 6 12 34 56 78', $cards[0]['phone']);
        self::assertSame('Aime le thé, pas le café', $cards[0]['notes']);
        self::assertSame(['Famille', 'Vélo'], $cards[0]['groups']);
    }

    public function testOutlookFrenchExportWithSemicolonsAndWindows1252(): void
    {
        $csv = mb_convert_encoding("Prénom;Nom;Société;Adresse de messagerie;Téléphone mobile;Catégories\nJérôme;Petit;Mairie;JEROME@Mairie.example;0601020304;Travail\n", 'Windows-1252', 'UTF-8');

        $cards = ContactCsv::read($csv);
        self::assertCount(1, $cards);
        self::assertSame('jerome@mairie.example', $cards[0]['address']);
        self::assertSame('Jérôme Petit', $cards[0]['name']);
        self::assertSame(['Travail'], $cards[0]['groups']);
    }

    public function testAVCardIsNotTakenForCsv(): void
    {
        self::assertFalse(ContactCsv::looksLikeCsv("BEGIN:VCARD\nVERSION:3.0\nEMAIL:a@b.example\nEND:VCARD\n"));
        self::assertSame([], ContactCsv::read("Name,Phone\nAnne,0102\n"));
    }

    public function testGermanAndItalianOutlookExports(): void
    {
        $de = ContactCsv::read("Vorname;Nachname;Firma;E-Mail-Adresse;Mobiltelefon\nJürgen;Weiß;Bäckerei GmbH;juergen@example.de;0170 123\n");
        self::assertSame('juergen@example.de', $de[0]['address']);
        self::assertSame('Jürgen Weiß', $de[0]['name']);
        self::assertSame('Bäckerei GmbH', $de[0]['organization']);
        self::assertSame('0170 123', $de[0]['phone']);

        $text = "Nome,Cognome,Indirizzo posta elettronica\nGiulia,Rossi,giulia@example.it\n";
        self::assertTrue(ContactCsv::looksLikeCsv($text));
        self::assertSame('Giulia Rossi', ContactCsv::read($text)[0]['name']);
    }
}
