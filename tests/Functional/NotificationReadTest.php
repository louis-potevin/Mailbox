<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\InstanceSettings;
use App\Entity\Notification;
use App\Repository\NotificationRepository;
use App\Security\MailUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Notifications read by opening them, one by one, or all at once. */
final class NotificationReadTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    /** @var array<string, Notification> */
    private array $notices = [];

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schema = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
        $this->em->persist(new InstanceSettings());
        foreach (['here' => ['bob@mail.test', '/settings/plan'], 'away' => ['bob@mail.test', 'https://status.example.org/x'], 'plain' => ['bob@mail.test', ''], 'other' => ['alice@mail.test', '/settings']] as $name => [$to, $link]) {
            $notice = new Notification($to, 'b1');
            [$notice->title, $notice->link] = [$name, $link];
            $this->em->persist($notice);
            $this->notices[$name] = $notice;
        }
        $this->em->flush();
        $this->client->loginUser(new MailUser('bob@mail.test'));
    }

    private function token(): string
    {
        $crawler = $this->client->request('GET', '/settings/plan');

        return (string) $crawler->filter('.bell__menu form[action$="/read"] input[name=_token]')->attr('value');
    }

    private function unread(string $name): bool
    {
        $this->em->clear();

        return self::getContainer()->get(NotificationRepository::class)->find($this->notices[$name]->id)?->isUnread() ?? throw new \LogicException();
    }

    public function testOpeningMarksReadThenLeadsToTheLink(): void
    {
        $token = $this->token();
        $this->client->request('POST', '/notifications/'.$this->notices['here']->id.'/open', ['_token' => $token]);
        self::assertResponseRedirects('/settings/plan');
        self::assertFalse($this->unread('here'));
        $this->client->request('POST', '/notifications/'.$this->notices['away']->id.'/open', ['_token' => $token]);
        self::assertResponseRedirects('https://status.example.org/x');
        self::assertFalse($this->unread('away'));
        self::assertTrue($this->unread('plain'));
    }

    public function testOneOrAllAreReadWithoutOpeningThem(): void
    {
        $token = $this->token();
        $this->client->request('POST', '/notifications/'.$this->notices['plain']->id.'/read', ['_token' => $token, 'back' => '/settings/plan']);
        self::assertResponseRedirects('/settings/plan');
        self::assertFalse($this->unread('plain'));
        self::assertTrue($this->unread('here'));
        $this->client->request('POST', '/notifications/read', ['_token' => $token, 'back' => '/mail']);
        self::assertResponseRedirects('/mail');
        self::assertFalse($this->unread('here'));
        self::assertTrue($this->unread('other'), 'Only the account’s own.');
    }

    public function testNothingElseIsReachable(): void
    {
        $token = $this->token();
        $this->client->request('POST', '/notifications/'.$this->notices['other']->id.'/read', ['_token' => $token]);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/notifications/'.$this->notices['other']->id.'/open', ['_token' => $token]);
        self::assertResponseStatusCodeSame(404);
        self::assertTrue($this->unread('other'));
        foreach (['https://evil.test/', '//evil.test/', '/\\evil.test', "/ok\n"] as $back) {
            $this->client->request('POST', '/notifications/'.$this->notices['plain']->id.'/read', ['_token' => $token, 'back' => $back]);
            self::assertResponseRedirects('/notifications', null, $back);
        }
        $this->client->request('POST', '/notifications/'.$this->notices['here']->id.'/read', ['_token' => 'wrong']);
        self::assertTrue($this->unread('here'), 'A forged request reads nothing.');
    }
}
