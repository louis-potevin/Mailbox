<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\InstanceSettings;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The server refuses weak passwords on its own: these requests are sent the
 * way a script would, without the page and its JavaScript checks.
 */
final class RegistrationPasswordTest extends WebTestCase
{
    private KernelBrowser $client;
    /** @var list<string> paths the mail server agent was asked for */
    private array $agentCalls = [];

    protected function setUp(): void
    {
        foreach (['MAILBOX_AGENT_URL' => 'http://agent.test', 'MAILBOX_AGENT_TOKEN' => 'test-token'] as $name => $value) {
            $_SERVER[$name] = $_ENV[$name] = $value;
        }
        $this->client = self::createClient();
        $this->client->disableReboot();
        $container = self::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->getConfiguration()->setUseSchemaEditorApi(true);
        $schema = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
        $settings = new InstanceSettings();
        $settings->registration = 'open';
        $em->persist($settings);
        $em->flush();
        $container->set('http_client', new MockHttpClient(function (string $method, string $url): MockResponse {
            $this->agentCalls[] = (string) parse_url($url, \PHP_URL_PATH);

            return new MockResponse('{}', ['response_headers' => ['content-type' => 'application/json']]);
        }));
    }

    protected function tearDown(): void
    {
        unset($_SERVER['MAILBOX_AGENT_URL'], $_ENV['MAILBOX_AGENT_URL'], $_SERVER['MAILBOX_AGENT_TOKEN'], $_ENV['MAILBOX_AGENT_TOKEN']);
        parent::tearDown();
    }

    /** @return iterable<string, array{string}> */
    public static function weakPasswords(): iterable
    {
        yield 'too short' => ['Ab1!'];
        yield 'no uppercase' => ['tartine-confiture-42'];
        yield 'no symbol' => ['TartineConfiture42'];
        yield 'no digit' => ['Tartine-Confiture!'];
        yield 'common word in disguise' => ['P@ssw0rd2026!'];
        yield 'keyboard run' => ['Azerty123456!'];
        yield 'own address' => ['Lucie.Dupont-2026'];
        yield 'too long' => [str_repeat('Aa1!', 300)];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('weakPasswords')]
    public function testAWeakPasswordIsRefusedByTheServer(string $password): void
    {
        $this->register($password);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.notice--danger');
        self::assertSame([], array_filter($this->agentCalls, static fn (string $p): bool => str_contains($p, 'account')));
    }

    public function testAStrongPasswordCreatesTheAccount(): void
    {
        $this->register('Tartine-Confiture-42');
        self::assertResponseRedirects('/login', 303);
        self::assertNotSame([], array_filter($this->agentCalls, static fn (string $p): bool => str_contains($p, 'account')));
    }

    private function register(string $password): void
    {
        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();
        $token = (string) $crawler->filter('input[name=_token]')->attr('value');
        $this->client->request('POST', '/register', [
            '_token' => $token, 'name' => 'lucie.dupont', 'password' => $password, 'confirm' => $password, 'terms' => '1', 'website' => '',
        ]);
    }
}
