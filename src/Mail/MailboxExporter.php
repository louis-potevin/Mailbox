<?php

declare(strict_types=1);

namespace App\Mail;

use App\Contacts\VCard;
use App\Imap\SearchCriteria;
use App\Repository\ContactRepository;
use App\Repository\LabelRepository;
use App\Repository\MailFilterRepository;
use ZipStream\CompressionMethod;
use ZipStream\ZipStream;

/**
 * Everything an account holds, as a ZIP written while it is downloaded:
 * messages (.eml, readable by every mail program), contacts, rules.
 */
final readonly class MailboxExporter
{
    private const int BATCH = 20;

    public function __construct(
        private MailboxSession $mailbox,
        private MailboxReader $reader,
        private ContactRepository $contacts,
        private LabelRepository $labels,
        private MailFilterRepository $filters,
    ) {
    }

    public function write(): void
    {
        set_time_limit(0);
        $address = $this->mailbox->address();
        $zip = new ZipStream(sendHttpHeaders: false, defaultCompressionMethod: CompressionMethod::DEFLATE, defaultDeflateLevel: 1);
        $zip->addFile('contacts.vcf', VCard::write($this->contacts->forOwner($address)));
        $zip->addFile('settings.json', (string) json_encode([
            'address' => $address,
            'exported_at' => new \DateTimeImmutable()->format(\DATE_ATOM),
            'labels' => array_map(static fn ($l): array => ['name' => $l->name, 'keyword' => $l->keyword], $this->labels->forOwner($address)),
            'filters' => array_map(static fn ($f): array => array_diff_key(get_object_vars($f), ['owner' => 1, 'id' => 1]), $this->filters->forOwner($address)),
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_PARTIAL_OUTPUT_ON_ERROR));

        $client = $this->mailbox->client();
        foreach ($this->reader->folders() as $folder) {
            $client->select($folder->path, true);
            $uids = $client->searchUids(SearchCriteria::all());
            $name = self::safe($folder->fullName());
            foreach (array_chunk($uids, self::BATCH) as $batch) {
                foreach ($client->fetch($batch, ['FLAGS', 'BODY.PEEK[]']) as $uid => $row) {
                    $raw = $row['BODY[]'] ?? null;
                    if (null === $raw) {
                        continue;
                    }
                    $zip->addFile('mail/'.$name.'/'.$uid.'.eml', (string) $raw);
                }
                if (connection_aborted()) {
                    return;
                }
            }
        }
        $zip->finish();
    }

    /** A folder's name as a path of the archive: nothing that climbs out. */
    private static function safe(string $name): string
    {
        $parts = array_map(static fn (string $p): string => trim((string) preg_replace('/[\x00-\x1f<>:"\/\\\\|?*]+/', '_', $p), '. '), explode(' › ', $name));

        return implode('/', array_map(static fn (string $p): string => '' === $p ? '_' : $p, $parts));
    }
}
