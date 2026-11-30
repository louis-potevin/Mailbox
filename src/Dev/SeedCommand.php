<?php

declare(strict_types=1);

namespace App\Dev;

use App\Entity\Contact;
use App\Entity\Label;
use App\Imap\ImapClient;
use App\Imap\Mailbox;
use App\Imap\SearchCriteria;
use App\Mail\ImapConnector;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Fills the development mailboxes with realistic messages (see SeedData).
 * The accounts must exist on the mail server: run it through `bin/dev seed`,
 * which creates them first. Development environment only.
 */
#[When(env: 'dev')]
#[AsCommand(name: 'app:dev:seed', description: 'Fill the development mailboxes with test messages')]
final class SeedCommand extends Command
{
    /** @var array<string, ImapClient> */
    private array $clients = [];
    /** @var list<array{0: string, 1: string, 2: string, 3: float, 4: list<string>}> */
    private array $queue = [];
    private readonly \DateTimeImmutable $now;

    public function __construct(
        private readonly ImapConnector $imap,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
        $this->now = new \DateTimeImmutable();
    }

    protected function configure(): void
    {
        $this->addOption('accounts', null, InputOption::VALUE_NONE, 'Only print "address password" lines, for bin/dev');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $accounts = SeedData::accounts();
        if ($input->getOption('accounts')) {
            foreach ($accounts as $address => $account) {
                $output->writeln($address.' '.$account['password']);
            }

            return Command::SUCCESS;
        }

        foreach ($accounts as $address => $account) {
            $client = $this->clients[$address] = $this->imap->connect($address, $account['password']);
            $existing = array_map(static fn (Mailbox $m): string => $m->path, $client->listMailboxes());
            foreach (SeedData::FOLDERS as $folder) {
                if (!\in_array($folder, $existing, true)) {
                    $client->createMailbox($folder);
                }
            }
            foreach ($client->listMailboxes() as $mailbox) {
                $client->select($mailbox->path);
                $client->expunge($client->searchUids(SearchCriteria::all()));
            }
        }

        $keywords = $this->addressBook($accounts);
        $count = 0;
        foreach ($accounts as $address => $account) {
            foreach (SeedData::external() as $i => $m) {
                $email = $this->email($m, $address, $account['name'])->from(new Address(...$m['from']));
                $email->getHeaders()->addIdHeader('Message-ID', \sprintf('ext%d.%s@seed.mail.test', $i, md5($address)));
                $this->append($address, $m['folder'], $email, $m['age'], isset($m['label']) ? [...$this->flags($m), $keywords[$address][$m['label']]] : $this->flags($m));
                ++$count;
            }
            foreach (SeedData::drafts() as $i => $d) {
                $email = new Email()->from(new Address($address, $account['name']))->to($d['to'])->subject($d['subject'])->text($d['text']);
                $this->append($address, 'Drafts', $email, 12 + 30 * $i, ['\\Seen', '\\Draft']);
                ++$count;
            }
        }

        $threads = [];
        foreach (SeedData::conversations() as $i => $m) {
            $sender = $m['from'];
            $email = new Email()
                ->from(new Address($sender, $accounts[$sender]['name']))
                ->to(...array_map(static fn (string $a): Address => new Address($a, $accounts[$a]['name']), $m['to']))
                ->subject($m['subject'])
                ->text($m['text']);
            if (!empty($m['cc'])) {
                $email->cc(...array_map(static fn (string $a): Address => new Address($a, $accounts[$a]['name']), $m['cc']));
            }
            $messageId = \sprintf('conv%d.%s@seed.mail.test', $i, $m['thread']);
            $email->getHeaders()->addIdHeader('Message-ID', $messageId);
            if (isset($threads[$m['thread']])) {
                $email->getHeaders()->addIdHeader('In-Reply-To', end($threads[$m['thread']]));
                $email->getHeaders()->addIdHeader('References', $threads[$m['thread']]);
            }
            $threads[$m['thread']][] = $messageId;
            $this->attach($email, $m['attach'] ?? []);
            $email->date($this->at($m['age']));

            $this->append($sender, 'Sent', $email, $m['age'], ['\\Seen']);
            ++$count;
            foreach (array_merge($m['to'], $m['cc'] ?? []) as $recipient) {
                $seen = !\in_array($recipient, $m['unreadFor'] ?? [], true);
                // Answered: the recipient wrote a later message in the thread.
                $answered = $this->repliedLater($recipient, $m['thread'], $i);
                $this->append($recipient, 'INBOX', $email, $m['age'], array_values(array_filter([$seen ? '\\Seen' : null, $answered ? '\\Answered' : null])));
                ++$count;
            }
        }

        // Oldest first, like real delivery: UIDs grow with dates.
        usort($this->queue, static fn (array $a, array $b): int => $b[3] <=> $a[3]);
        foreach ($this->queue as [$address, $folder, $raw, $age, $flags]) {
            $this->clients[$address]->append($folder, $raw, $flags, $this->at($age));
        }
        foreach ($this->clients as $client) {
            $client->logout();
        }
        $io->success(\sprintf('%d messages in %d mailboxes.', $count, \count($accounts)));
        $io->table(['Address', 'Password', 'Role'], array_map(
            static fn (string $a, array $acc): array => [$a, $acc['password'], $acc['admin'] ? 'admin' : 'user'],
            array_keys($accounts),
            $accounts,
        ));

        return Command::SUCCESS;
    }

    /**
     * Contacts (the other accounts) and labels of every account.
     *
     * @param array<string, array{name: string}> $accounts
     *
     * @return array<string, array<string, string>> IMAP keyword by account and label
     */
    private function addressBook(array $accounts): array
    {
        $keywords = [];
        foreach ($accounts as $owner => $_) {
            foreach ($accounts as $address => $account) {
                if ($address !== $owner && null === $this->em->getRepository(Contact::class)->findOneBy(['owner' => $owner, 'address' => $address])) {
                    $this->em->persist(new Contact($owner, $address, $account['name']));
                }
            }
            foreach (SeedData::LABELS as $name => $hue) {
                $label = $this->em->getRepository(Label::class)->findOneBy(['owner' => $owner, 'name' => $name]) ?? new Label($owner);
                $label->name = $name;
                $label->hue = $hue;
                $this->em->persist($label);
                $keywords[$owner][$name] = $label->keyword;
            }
        }
        $this->em->flush();

        return $keywords;
    }

    /**
     * @param array<string, mixed> $m
     */
    private function email(array $m, string $to, string $toName): Email
    {
        $email = new Email()->to(new Address($to, $toName))->subject($m['subject'])->text($m['text'])->date($this->at($m['age']));
        if (isset($m['html'])) {
            $email->html(self::html($m['html'], $m['text']));
        }
        $this->attach($email, $m['attach'] ?? []);

        return $email;
    }

    /**
     * @param array<string, mixed> $m
     *
     * @return list<string>
     */
    private function flags(array $m): array
    {
        return array_values(array_filter([
            ($m['seen'] ?? false) ? '\\Seen' : null,
            ($m['flagged'] ?? false) ? '\\Flagged' : null,
        ]));
    }

    private function repliedLater(string $address, string $thread, int $index): bool
    {
        return array_any(SeedData::conversations(), static fn (array $m, $j): bool => $j > $index && $m['thread'] === $thread && $m['from'] === $address);
    }

    /**
     * @param list<string> $flags
     */
    private function append(string $address, string $folder, Email $email, float $ageHours, array $flags): void
    {
        $this->queue[] = [$address, $folder, $email->toString(), $ageHours, $flags];
    }

    private function at(float $ageHours): \DateTimeImmutable
    {
        return $this->now->modify(\sprintf('-%d minutes', (int) round($ageHours * 60)));
    }

    /**
     * @param list<string> $names
     */
    private function attach(Email $email, array $names): void
    {
        foreach ($names as $name) {
            [$body, $type] = match (pathinfo($name, \PATHINFO_EXTENSION)) {
                'pdf' => [self::pdf(pathinfo($name, \PATHINFO_FILENAME)), 'application/pdf'],
                'png' => [self::png(), 'image/png'],
                default => ["Colonne A;Colonne B\n1;2\n", 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            };
            $email->attach($body, $name, $type);
        }
    }

    /** A minimal one-page PDF showing a title. */
    private static function pdf(string $title): string
    {
        $text = 'BT /F1 24 Tf 72 720 Td ('.preg_replace('/[()\\\\]/', '', $title).') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            \sprintf("<< /Length %d >>\nstream\n%s\nendstream", \strlen($text), $text),
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = \strlen($pdf);
            $pdf .= \sprintf("%d 0 obj\n%s\nendobj\n", $i + 1, $object);
        }
        $xref = \strlen($pdf);
        $pdf .= \sprintf("xref\n0 %d\n0000000000 65535 f \n", \count($objects) + 1);
        foreach ($offsets as $offset) {
            $pdf .= \sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.\sprintf("trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", \count($objects) + 1, $xref);
    }

    /** A small landscape picture (mountains under a blue sky), 64×40 PNG. */
    private static function png(): string
    {
        [$w, $h] = [64, 40];
        $raw = '';
        for ($y = 0; $y < $h; ++$y) {
            $raw .= "\0";
            for ($x = 0; $x < $w; ++$x) {
                $mountain = $y > 22 - (int) (10 * abs(sin($x / 9)));
                $raw .= $mountain ? pack('C3', 60 + $y, 110 + $y, 70) : pack('C3', 120 + $y * 2, 170 + $y, 235);
            }
        }
        $chunk = static fn (string $type, string $data): string => pack('N', \strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0)).$chunk('IDAT', (string) gzcompress($raw)).$chunk('IEND', '');
    }

    private static function html(string $kind, string $text): string
    {
        $paragraph = nl2br(htmlspecialchars($text));
        if ('design' === $kind) {
            return <<<HTML
                <table width="100%" cellpadding="0" cellspacing="0" style="background:#111827;font-family:Georgia,serif">
                  <tr><td style="padding:32px;text-align:center"><img src="https://images.design.example/logo.png" width="120" alt="Design Weekly"></td></tr>
                  <tr><td style="padding:0 32px 32px;color:#f9fafb;font-size:28px;font-weight:bold">Dark mode done right</td></tr>
                  <tr><td style="background:#ffffff;padding:32px;color:#1f2937;font-size:16px;line-height:1.6">{$paragraph}
                    <p><a href="https://design.example/dark-mode" style="display:inline-block;background:#6366f1;color:#fff;padding:12px 20px;border-radius:6px;text-decoration:none">Read the article</a></p>
                    <img src="https://track.design.example/open.gif?u=42" width="1" height="1" alt="">
                  </td></tr>
                </table>
                HTML;
        }

        return <<<HTML
            <div style="max-width:600px;margin:auto;font-family:Arial,sans-serif;color:#222">
              <div style="background:#b91c1c;color:#fff;padding:20px 24px;font-size:22px;font-weight:bold">Le Courrier du matin</div>
              <img src="https://cdn.lecourrier.example/une.jpg" alt="À la une" style="width:100%">
              <div style="padding:24px;font-size:15px;line-height:1.6">{$paragraph}</div>
              <table width="100%" style="border-top:1px solid #eee;font-size:14px">
                <tr><td style="padding:12px 24px"><strong>Météo</strong><br>Angoulême : 6°C, averses</td>
                    <td style="padding:12px 24px"><strong>Agenda</strong><br>Marché de Noël dès samedi</td></tr>
              </table>
              <p style="padding:24px;font-size:12px;color:#888">Vous recevez ce message car vous êtes abonné. <a href="https://lecourrier.example/desabonnement">Se désabonner</a></p>
            </div>
            HTML;
    }
}
