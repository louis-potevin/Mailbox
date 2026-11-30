<?php

declare(strict_types=1);

namespace App\Tests\Transfer;

use App\Imap\Mailbox;
use App\Transfer\Runner;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class RunnerTest extends TestCase
{
    public function testFoldersInOrderWithoutJunkNorViews(): void
    {
        $folder = static fn (string $path, string ...$flags): Mailbox => new Mailbox($path, '/', array_values($flags), 1, 0, 1);
        $kept = Runner::folders([
            $folder('[Gmail]', '\\Noselect'), $folder('[Gmail]/All Mail', '\\All'), $folder('[Gmail]/Spam', '\\Junk'), $folder('[Gmail]/Starred', '\\Flagged'),
            $folder('Clients'), $folder('[Gmail]/Sent Mail', '\\Sent'), $folder('INBOX'), $folder('INBOX.Corbeille'), $folder('Trash'),
        ]);
        self::assertSame(['INBOX', '[Gmail]/Sent Mail', 'Clients', '[Gmail]/All Mail'], array_map(static fn (Mailbox $m): string => $m->path, $kept));
    }

    #[TestWith(['INBOX.Clients.2025', '.', 'Clients/2025'])]
    #[TestWith(['Clients/2025', '/', 'Clients/2025'])]
    #[TestWith(['[Gmail]/Perso', '/', 'Perso'])]
    #[TestWith(['a/b', '.', 'a-b'])]
    #[TestWith(['x*y', '/', 'x-y'])]
    public function testPaths(string $path, string $delimiter, string $expected): void
    {
        self::assertSame($expected, Runner::path(new Mailbox($path, $delimiter, [], 0, 0, 0)));
    }

    public function testIdentifiers(): void
    {
        self::assertSame(Runner::identifier("Message-ID: <a@b.example>\r\n"), Runner::identifier("Message-Id:\r\n <a@b.example>"));
        self::assertNull(Runner::identifier(''));
    }
}
