<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\ScannerUnavailable;
use App\Security\VirusScanner;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class VirusScannerTest extends TestCase
{
    public function testReadsClamdAnswers(): void
    {
        self::assertSame('', VirusScanner::verdict('stream: OK'));
        self::assertSame('Eicar-Test-Signature', VirusScanner::verdict('stream: Eicar-Test-Signature FOUND'));
        self::assertSame('Sanesecurity.Phishing.Bank.1234.UNOFFICIAL', VirusScanner::verdict('stream: Sanesecurity.Phishing.Bank.1234.UNOFFICIAL FOUND'));
    }

    public function testAnAnswerThatIsNotAVerdictLetsNothingThrough(): void
    {
        $this->expectException(ScannerUnavailable::class);
        VirusScanner::verdict('INSTREAM size limit exceeded. ERROR');
    }

    public function testNoScannerConfiguredMeansNoCheck(): void
    {
        $scanner = new VirusScanner('', new ArrayAdapter(), new NullLogger());
        self::assertFalse($scanner->enabled());
        self::assertNull($scanner->scan('anything'));
    }

    public function testAScannerThatDoesNotAnswerIsReported(): void
    {
        $scanner = new VirusScanner('tcp://127.0.0.1:1', new ArrayAdapter(), new NullLogger());
        $this->expectException(ScannerUnavailable::class);
        $scanner->scan('anything');
    }

    /** Against a real clamd when one is reachable (the development mail container). */
    public function testFindsTheEicarTestFileEvenInsideAnArchive(): void
    {
        $socket = @stream_socket_client('tcp://127.0.0.1:3310', $code, $error, 1);
        if (false === $socket) {
            self::markTestSkipped('No ClamAV daemon on 127.0.0.1:3310.');
        }
        fclose($socket);
        $scanner = new VirusScanner('tcp://127.0.0.1:3310', new ArrayAdapter(), new NullLogger());
        $eicar = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';
        // Several signature sets know it; whichever answers first names it.
        self::assertMatchesRegularExpression('/eicar/i', (string) $scanner->scan($eicar));
        self::assertNull($scanner->scan('Bonjour, voici le devis.'));
        $file = (string) tempnam(sys_get_temp_dir(), 'zip');
        $zip = new \ZipArchive();
        $zip->open($file, \ZipArchive::OVERWRITE);
        $zip->addFromString('facture.txt', $eicar);
        $zip->close();
        self::assertMatchesRegularExpression('/eicar/i', (string) $scanner->scan((string) file_get_contents($file)));
        unlink($file);
    }
}
