<?php

declare(strict_types=1);

namespace App\Tests\Contacts;

use App\Contacts\VCard;
use App\Entity\Contact;
use PHPUnit\Framework\TestCase;

final class VCardTest extends TestCase
{
    public function testWhatIsWrittenIsReadBack(): void
    {
        $contact = new Contact('me@mail.test', 'lea@example.org', 'Léa; Martin, "Dr"');
        $contact->notes = "Ligne 1\nLigne 2 \\ fin ".str_repeat('é', 100);
        $contact->organization = 'A, B';
        $contact->groups = ['Famille', 'Équipe; projet'];
        $text = VCard::write([$contact]);
        foreach (explode("\r\n", $text) as $line) {
            self::assertLessThanOrEqual(76, \strlen($line));
        }
        self::assertSame([['address' => 'lea@example.org', 'name' => 'Léa; Martin, "Dr"', 'organization' => 'A, B', 'phone' => '', 'notes' => $contact->notes, 'groups' => ['Famille', 'Équipe; projet']]], VCard::read($text));
    }

    public function testGroupsAreTrimmedDeduplicatedAndCapped(): void
    {
        self::assertSame(['Équipe', 'famille'], Contact::groupsFrom(" Équipe ,, famille,ÉQUIPE,\tFamille  "));
        self::assertSame([], Contact::groupsFrom(' , '));
        self::assertCount(Contact::GROUPS, Contact::groupsFrom(implode(',', range(1, 30))));
        self::assertSame(40, mb_strlen(Contact::groupsFrom(str_repeat('é', 60))[0]));
    }

    public function testOtherVersionsAndInjection(): void
    {
        $read = VCard::read("BEGIN:VCARD\r\nVERSION:2.1\r\nN;CHARSET=UTF-8;ENCODING=QUOTED-PRINTABLE:Lef=C3=A8vre;Bob\r\nitem1.EMAIL;INTERNET:Bob@Example.org\r\nEMAIL:pas une adresse\r\nEND:VCARD\r\n");
        self::assertSame(['bob@example.org', 'Bob Lefèvre'], [$read[0]['address'], $read[0]['name']]);
        self::assertCount(1, $read);

        $evil = new Contact('me@mail.test', 'a@example.org', "X\r\nEND:VCARD\r\nBEGIN:VCARD\r\nEMAIL:evil@example.org");
        self::assertCount(1, VCard::read(VCard::write([$evil])));
    }
}
