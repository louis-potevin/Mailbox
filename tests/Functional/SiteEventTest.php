<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\InstanceSettings;
use App\Entity\SiteEvent;
use App\Repository\SiteEventRepository;
use App\Repository\UserSettingsRepository;
use App\Seasonal\EventForm;
use App\Seasonal\Seasons;
use App\Security\MailUser;
use App\Twig\SiteEventExtension;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/** Special events: their days, who may plan them, who sees them. */
final class SiteEventTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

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
        $this->em->flush();
    }

    public function testTheUsualDaysMoveWithTheYear(): void
    {
        self::assertSame(['2027-03-21', '2027-03-29'], self::days('easter', '2027-01-10'), 'Easter 2027 is on 28 March.');
        self::assertSame(['2026-04-05', '2026-04-06'], [Seasons::easter(2026)->format('Y-m-d'), Seasons::easter(2026)->modify('+1 day')->format('Y-m-d')]);
        self::assertSame('2026-11-27', Seasons::blackFriday(2026)->format('Y-m-d'));
        self::assertSame('2027-11-26', Seasons::blackFriday(2027)->format('Y-m-d'));
        self::assertSame(['2026-12-27', '2027-01-03'], self::days('newyear', '2027-01-02'), 'New Year spans two years.');
        self::assertSame(['2027-10-20', '2027-10-31'], self::days('halloween', '2026-11-05'), 'Once over, the next year.');
    }

    /** @return array{string, string} */
    private static function days(string $theme, string $today): array
    {
        return array_map(static fn (\DateTimeImmutable $d): string => $d->format('Y-m-d'), Seasons::days($theme, new \DateTimeImmutable($today)));
    }

    public function testTheLatestStartedEventWins(): void
    {
        $christmas = new SiteEvent('christmas', new \DateTimeImmutable('2026-11-30'));
        $friday = new SiteEvent('blackfriday', new \DateTimeImmutable('2026-11-20'));
        [$friday->starts, $friday->ends] = [new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-03')];
        $events = self::getContainer()->get(SiteEventRepository::class);
        $events->save($christmas);
        $events->save($friday);
        self::assertSame('blackfriday', $events->current(new \DateTimeImmutable('2026-12-02 18:00'))?->theme);
        self::assertSame('christmas', $events->current(new \DateTimeImmutable('2026-12-26 23:59'))?->theme);
        self::assertNull($events->current(new \DateTimeImmutable('2026-12-27')));
    }

    public function testTheServerChecksWhatTheAdministrationSends(): void
    {
        $valid = ['theme' => 'halloween', 'starts' => '2026-10-20', 'ends' => '2026-10-31'];
        foreach ([
            ['link' => 'javascript:alert(1)'],
            ['link' => '//evil.test/x'],
            ['starts' => '2026-10-31', 'ends' => '2026-10-01'],
            ['starts' => '2026-02-30'],
            ['ends' => '2027-06-01'],
            ['title' => str_repeat('x', 81)],
            ['text' => str_repeat('x', 241)],
            ['starts' => ['2026-10-20']],
        ] as $bad) {
            self::assertNotSame([], EventForm::apply(new SiteEvent(), $bad + $valid), (string) json_encode($bad));
        }
        $event = new SiteEvent();
        self::assertSame([], EventForm::apply($event, ['title' => ' Boo ', 'link' => '/pricing'] + $valid));
        self::assertSame(['halloween', 'Boo', '2026-10-31'], [$event->theme, $event->title, $event->ends->format('Y-m-d')]);
        $this->expectException(\InvalidArgumentException::class);
        EventForm::apply(new SiteEvent(), ['theme' => 'unknown'] + $valid);
    }

    public function testOnlyAnAdministratorReachesThePage(): void
    {
        $this->client->request('GET', '/admin/events');
        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testVisitorsSeeTheBannerUntilTheyCloseIt(): void
    {
        $event = new SiteEvent('christmas');
        [$event->starts, $event->ends, $event->text, $event->link] = [new \DateTimeImmutable('yesterday'), new \DateTimeImmutable('tomorrow'), '<b>Fête</b>', 'javascript:alert(1)'];
        self::getContainer()->get(SiteEventRepository::class)->save($event);
        $crawler = $this->client->request('GET', '/en');
        self::assertResponseIsSuccessful();
        self::assertSame('christmas', $crawler->filter('html')->attr('data-event'));
        self::assertSelectorTextContains('.event-site__title', 'Happy holidays');
        self::assertSame('<b>Fête</b>', $crawler->filter('.event-site__body')->text(), 'Shown as text.');
        self::assertCount(0, $crawler->filter('.event-site a.event-button'), 'A link that was not checked is not shown.');

        $this->client->getCookieJar()->set(new Cookie(SiteEventExtension::CLOSED, $event->key()));
        $crawler = $this->client->request('GET', '/en');
        self::assertCount(0, $crawler->filter('.event-site'));
        self::assertSame('christmas', $crawler->filter('html')->attr('data-event'), 'Closing the banner keeps the decoration.');
    }

    public function testDecorationsCanBeTurnedOff(): void
    {
        $event = new SiteEvent('halloween');
        [$event->starts, $event->ends] = [new \DateTimeImmutable('yesterday'), new \DateTimeImmutable('tomorrow')];
        self::getContainer()->get(SiteEventRepository::class)->save($event);
        $container = self::getContainer();
        $container->get('request_stack')->push(Request::create('/mail'));
        $container->get('security.token_storage')->setToken(new UsernamePasswordToken(new MailUser('bob@mail.test'), 'main', ['ROLE_USER']));
        $extension = $container->get(SiteEventExtension::class);
        self::assertSame('halloween', $extension->current()['theme'] ?? null);
        $settings = $container->get(UserSettingsRepository::class)->forAddress('bob@mail.test');
        $settings->seasonalDecor = false;
        $container->get(UserSettingsRepository::class)->save($settings);
        $extension->reset();
        $container->get(\App\Twig\AppearanceExtension::class)->reset();
        self::assertNull($extension->current(), 'No decoration, no banner.');
    }

    public function testWordsWrittenInOneLanguageAreShownOnlyToItsReaders(): void
    {
        $event = new SiteEvent('christmas');
        [$event->starts, $event->ends, $event->title, $event->text, $event->link, $event->linkLabel, $event->locale] = [new \DateTimeImmutable('yesterday'), new \DateTimeImmutable('tomorrow'), 'Joyeuses fêtes à tous', 'Jusqu’au 31 décembre', '/pricing', 'Voir les offres', 'fr'];
        self::getContainer()->get(SiteEventRepository::class)->save($event);

        $crawler = $this->client->request('GET', '/fr');
        self::assertSelectorTextContains('.event-site__title', 'Joyeuses fêtes à tous');
        self::assertSelectorTextContains('.event-site__body', 'Jusqu’au 31 décembre');
        self::assertSelectorTextContains('.event-site a.event-button', 'Voir les offres');

        $crawler = $this->client->request('GET', '/de');
        self::assertSelectorTextNotContains('.event-site__title', 'Joyeuses');
        self::assertCount(0, $crawler->filter('.event-site__body'));
        self::assertSelectorTextNotContains('.event-site a.event-button', 'Voir les offres');
        self::assertSame('christmas', $crawler->filter('meta[name="mb-event"]')->attr('content'), 'Turbo visits read the event again.');
    }
}
