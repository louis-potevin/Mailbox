<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Billing\Billing;
use App\Billing\Plans;
use App\Entity\AdventGift;
use App\Entity\InstanceSettings;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Repository\AdventClaimRepository;
use App\Repository\SubscriptionRepository;
use App\Seasonal\Advent;
use App\Seasonal\AdventDoor;
use App\Seasonal\AdventRefused;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The Advent calendar: a door opens on its day only, gives what the plan of
 * the account holds, and never costs more than it brings.
 */
final class AdventTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private AdventDoor $door;
    private InstanceSettings $settings;
    /** @var array<string, Plan> */
    private array $plans = [];
    /** @var list<array{string, string}> path and body of each call to Stripe */
    private array $stripe = [];
    private string $price = 'price_plus_m';
    /** @var array<string, string> */
    private array $meta = [];
    private bool $stripeDown = false;
    private mixed $stripeKey = null;

    protected function setUp(): void
    {
        $this->stripeKey = $_ENV['STRIPE_SECRET_KEY'] ?? '';
        $_SERVER['STRIPE_SECRET_KEY'] = $_ENV['STRIPE_SECRET_KEY'] = 'sk_test_fake';
        self::bootKernel();
        $container = self::getContainer();
        $container->set('http_client', new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            $path = (string) parse_url($url, \PHP_URL_PATH);
            $this->stripe[] = [$path, urldecode((string) ($options['body'] ?? ''))];
            if ($this->stripeDown) {
                return new MockResponse('{}', ['http_code' => 500]);
            }

            return new MockResponse((string) json_encode(match (true) {
                str_ends_with($path, '/coupons') => ['id' => 'co_advent'],
                str_ends_with($path, '/checkout/sessions') => ['url' => 'https://checkout.stripe.test/s'],
                str_contains($path, '/balance_transactions') => ['id' => 'cbtxn_1'],
                default => ['id' => basename($path), 'status' => 'active', 'customer' => 'sub_1' === basename($path) ? 'cus_1' : 'cus_2', 'metadata' => $this->meta, 'items' => ['data' => [['id' => 'si_1', 'price' => ['id' => $this->price, 'recurring' => ['interval' => 'month']], 'current_period_end' => time() + 15 * 86400]]]],
            }));
        }));
        $this->em = $container->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schema = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
        $this->settings = new InstanceSettings();
        [$this->settings->plansEnabled, $this->settings->adventEnabled] = [true, true];
        $this->em->persist($this->settings);
        foreach ([['Free', 0, 0, 5, ''], ['Plus', 400, 4000, 50, 'plus'], ['Pro', 800, 8000, 500, 'pro']] as $i => [$name, $monthly, $yearly, $filters, $stripe]) {
            $plan = new Plan();
            [$plan->name, $plan->monthly, $plan->yearly, $plan->filters, $plan->aliases, $plan->position] = [$name, $monthly, $yearly, $filters, 0, $i];
            if ('' !== $stripe) {
                [$plan->stripeMonthly, $plan->stripeYearly] = ['price_'.$stripe.'_m', 'price_'.$stripe.'_y'];
            }
            $this->em->persist($plan);
            $this->plans[$name] = $plan;
        }
        $paid = new Subscription('plus@mail.test');
        [$paid->plan, $paid->status, $paid->subscriptionId, $paid->customerId, $paid->periodEnd] = [$this->plans['Plus'], 'active', 'sub_1', 'cus_1', new \DateTimeImmutable('+15 days')];
        $given = new Subscription('given@mail.test');
        [$given->plan, $given->status, $given->periodEnd] = [$this->plans['Plus'], 'given', new \DateTimeImmutable('2100-01-10')];
        $this->em->persist($paid);
        $this->em->persist($given);
        foreach ([
            ['Free', 3, 'aliases', 2, null], ['Free', 4, 'trial', 3, 'Plus'], ['Free', 5, 'discount', 20, 'Plus'],
            ['Plus', 3, 'days', 2, null], ['Plus', 4, 'discount', 25, 'Pro'], ['Plus', 5, 'storage', 512, null],
        ] as [$plan, $day, $kind, $amount, $target]) {
            $gift = new AdventGift($this->plans[$plan], $day);
            [$gift->kind, $gift->amount, $gift->target] = [$kind, $amount, null === $target ? null : $this->plans[$target]];
            $this->em->persist($gift);
        }
        $this->em->flush();
        $this->door = $container->get(AdventDoor::class);
    }

    protected function tearDown(): void
    {
        $_SERVER['STRIPE_SECRET_KEY'] = $_ENV['STRIPE_SECRET_KEY'] = $this->stripeKey;
        parent::tearDown();
    }

    /** A moment, Paris time. */
    private static function at(string $when): \DateTimeImmutable
    {
        return new \DateTimeImmutable($when, new \DateTimeZone('Europe/Paris'));
    }

    private function refused(string $owner, int $day, \DateTimeImmutable $now): string
    {
        try {
            $this->door->open($owner, $day, $now);
        } catch (AdventRefused $refused) {
            return $refused->getMessage();
        }
        self::fail('The door opened.');
    }

    public function testTheDayIsTheDayInParis(): void
    {
        self::assertSame(1, Advent::day(new \DateTimeImmutable('2026-11-30T23:00:00Z')), 'Midnight in Paris, 11 p.m. in London.');
        self::assertNull(Advent::day(new \DateTimeImmutable('2026-11-30T22:59:59Z')));
        self::assertSame(3, Advent::day(new \DateTimeImmutable('2026-12-03T22:59:59Z')));
        self::assertSame(4, Advent::day(new \DateTimeImmutable('2026-12-03T23:00:00Z')));
        self::assertSame(25, Advent::day(self::at('2026-12-25 23:59')));
        self::assertNull(Advent::day(self::at('2026-12-26 00:00')));
        self::assertSame(2, Advent::day(new \DateTimeImmutable('2026-12-03 10:00', new \DateTimeZone('Pacific/Kiritimati'))), 'Already the 3rd on a device set to Kiribati: still the 2nd in Paris.');
    }

    public function testADoorOpensOnItsDayOnlyAndOnce(): void
    {
        $claim = $this->door->open('free@mail.test', 3, self::at('2099-12-03 23:59'));
        self::assertSame(['aliases', 2], [$claim->kind, $claim->amount]);
        self::assertStringContainsString('already', $this->refused('free@mail.test', 3, self::at('2099-12-03 23:59')));
        self::assertStringContainsString('not before', $this->refused('free@mail.test', 4, self::at('2099-12-03 23:59')));
        self::assertStringContainsString('no longer', $this->refused('free@mail.test', 2, self::at('2099-12-03 12:00')));
        self::assertStringContainsString('no longer', $this->refused('free@mail.test', 3, self::at('2099-12-04 00:00')));
        self::assertStringContainsString('closed', $this->refused('free@mail.test', 26, self::at('2099-12-26 09:00')));
        self::assertStringContainsString('closed', $this->refused('free@mail.test', 30, self::at('2099-11-30 09:00')));
        self::assertStringContainsString('Nothing', $this->refused('free@mail.test', 6, self::at('2099-12-06 09:00')));
        $this->settings->adventEnabled = false;
        $this->em->flush();
        self::assertStringContainsString('closed', $this->refused('free@mail.test', 4, self::at('2099-12-04 09:00')));
    }

    public function testEachPlanHasItsOwnDoorsAndTheyLast(): void
    {
        $plans = self::getContainer()->get(Plans::class);
        self::assertSame(0, $plans->aliases('free@mail.test'));
        $this->door->open('free@mail.test', 3, self::at('2099-12-03 09:00'));
        self::assertSame(2, $plans->aliases('free@mail.test'), 'Kept for good, every year counted.');

        $claim = $this->door->open('plus@mail.test', 3, self::at('2099-12-03 09:00'));
        self::assertSame(intdiv(400 * 12 * 2, 365), $claim->credit, 'Two days of 4 € a month.');
        [$path, $body] = array_values(array_filter($this->stripe, static fn (array $c): bool => str_contains($c[0], 'balance_transactions')))[0];
        self::assertSame('/v1/customers/cus_1/balance_transactions', $path);
        self::assertStringContainsString('amount=-26', $body);
        self::assertStringContainsString('currency=eur', $body);
    }

    public function testDaysOfferedToAGivenPlanMoveItsEnd(): void
    {
        $claim = $this->door->open('given@mail.test', 3, self::at('2099-12-03 09:00'));
        self::assertSame(0, $claim->credit);
        $this->em->clear();
        self::assertSame('2100-01-12', self::getContainer()->get(SubscriptionRepository::class)->forOwner('given@mail.test')?->periodEnd?->format('Y-m-d'));
        self::assertSame([], array_filter($this->stripe, static fn (array $c): bool => str_contains($c[0], 'balance')), 'Nothing paid, nothing to credit.');
    }

    public function testWithoutStripeTheDoorStaysClosedForLaterToday(): void
    {
        $this->stripeDown = true;
        self::assertStringContainsString('try again', $this->refused('plus@mail.test', 3, self::at('2099-12-03 09:00')));
        self::assertSame([], self::getContainer()->get(AdventClaimRepository::class)->opened('plus@mail.test', 2099));
        $this->stripeDown = false;
        self::assertSame('days', $this->door->open('plus@mail.test', 3, self::at('2099-12-03 10:00'))->kind);
    }

    public function testATrialLendsTheOptionsOfABetterPlanForItsDays(): void
    {
        $plans = self::getContainer()->get(Plans::class);
        self::assertSame(5, $plans->filters('free@mail.test'));
        $claim = $this->door->open('free@mail.test', 4, self::at('2099-12-04 09:00'));
        self::assertSame('2099-12-07', $claim->until?->format('Y-m-d'));
        self::assertSame('Plus', $plans->limits('free@mail.test')?->name);
        self::assertSame(50, $plans->filters('free@mail.test'));
        self::assertSame('Free', $plans->of('free@mail.test')?->name, 'What is paid for does not change.');
        self::assertNull(self::getContainer()->get(AdventClaimRepository::class)->trial('free@mail.test', self::at('2099-12-07 09:01')));
    }

    public function testADiscountGoesWithTheFirstPaymentOnce(): void
    {
        $claim = $this->door->open('free@mail.test', 5, self::at('2099-12-05 09:00'));
        $billing = self::getContainer()->get(Billing::class);
        $billing->checkout('free@mail.test', $this->plans['Plus'], 'month', 'fr');
        $coupon = array_values(array_filter($this->stripe, static fn (array $c): bool => str_ends_with($c[0], '/coupons')))[0][1];
        self::assertStringContainsString('percent_off=20', $coupon);
        self::assertStringContainsString('duration=once', $coupon);
        $session = array_values(array_filter($this->stripe, static fn (array $c): bool => str_ends_with($c[0], '/checkout/sessions')))[0][1];
        self::assertStringContainsString('discounts[0][coupon]=co_advent', $session);
        self::assertStringContainsString('[advent_claim]='.$claim->id, $session);

        // Stripe tells the subscription started with it: used.
        [$this->meta, $this->price] = [['owner' => 'free@mail.test', 'advent_claim' => (string) $claim->id], 'price_plus_m'];
        $billing->handle(['type' => 'checkout.session.completed', 'data' => ['object' => ['mode' => 'subscription', 'subscription' => 'sub_2', 'client_reference_id' => 'free@mail.test']]]);
        $this->em->clear();
        self::assertTrue(self::getContainer()->get(AdventClaimRepository::class)->find($claim->id)?->used);
        self::assertNull(self::getContainer()->get(AdventClaimRepository::class)->discount('free@mail.test', $this->plans['Plus'], self::at('2099-12-06 09:00')));
    }

    public function testAMoveToABetterPlanIsDiscountedOnlyWhenItStillPaysMore(): void
    {
        $claim = $this->door->open('plus@mail.test', 4, self::at('2099-12-04 09:00'));
        $billing = self::getContainer()->get(Billing::class);
        $moved = fn (): array => array_values(array_filter($this->stripe, static fn (array $c): bool => '/v1/subscriptions/sub_1' === $c[0] && str_contains($c[1], 'coupon')));

        // −50 % on Pro (8 €) is 4 €: no more than Plus today. Not used.
        $claim->amount = 50;
        $this->em->flush();
        $this->price = 'price_pro_m';
        $billing->handle(['type' => 'customer.subscription.updated', 'data' => ['object' => ['id' => 'sub_1']]]);
        self::assertSame([], $moved());

        // Back on Plus, then −25 %: 6 € a month, more than 4 €.
        $this->price = 'price_plus_m';
        $billing->handle(['type' => 'customer.subscription.updated', 'data' => ['object' => ['id' => 'sub_1']]]);
        $this->em->clear();
        $claim = self::getContainer()->get(AdventClaimRepository::class)->find($claim->id) ?? throw new \LogicException();
        $claim->amount = 25;
        $this->em->flush();
        $this->price = 'price_pro_m';
        $billing->handle(['type' => 'customer.subscription.updated', 'data' => ['object' => ['id' => 'sub_1']]]);
        self::assertCount(1, $moved());
        $this->em->clear();
        self::assertTrue(self::getContainer()->get(AdventClaimRepository::class)->find($claim->id)?->used);
    }

    public function testTheServerChecksTheCalendarOfAPlan(): void
    {
        $sold = array_values($this->plans);
        $check = static fn (Plan $plan, array $row): array => Advent::check($plan, [1 => $row], $sold)['errors'];
        self::assertNotSame([], $check($this->plans['Free'], ['kind' => 'days', 'amount' => 2]), 'No days for those who pay nothing.');
        self::assertNotSame([], $check($this->plans['Pro'], ['kind' => 'trial', 'amount' => 3, 'target' => $this->plans['Plus']->id]), 'A trial is of a better plan.');
        self::assertNotSame([], $check($this->plans['Plus'], ['kind' => 'discount', 'amount' => 60, 'target' => $this->plans['Pro']->id]));
        self::assertNotSame([], $check($this->plans['Plus'], ['kind' => 'storage', 'amount' => 999999]));
        self::assertNotSame([], $check($this->plans['Plus'], ['kind' => 'money', 'amount' => 1]));
        self::assertSame([], $check($this->plans['Plus'], ['kind' => 'discount', 'amount' => 25, 'target' => (string) $this->plans['Pro']->id]));
        $many = array_fill(1, 4, ['kind' => 'days', 'amount' => 5]);
        self::assertArrayHasKey(0, Advent::check($this->plans['Pro'], $many, $sold)['errors'], 'At most 18 days in all.');
    }

    public function testTheSuggestedCalendarsFollowTheRulesAndGiveMoreToBetterPlans(): void
    {
        $sold = array_values($this->plans);
        $days = [];
        foreach (['Free' => 'Plus', 'Plus' => 'Pro', 'Pro' => null] as $name => $next) {
            $gifts = Advent::suggest($this->plans[$name], null === $next ? null : $this->plans[$next]);
            self::assertCount(25, $gifts);
            $rows = array_map(static fn (AdventGift $g): array => ['kind' => $g->kind, 'amount' => $g->amount, 'target' => $g->target?->id], $gifts);
            self::assertSame([], Advent::check($this->plans[$name], $rows, $sold)['errors'], $name);
            $days[$name] = Advent::cost($this->plans[$name], $gifts)['days'];
        }
        self::assertSame(0, $days['Free']);
        self::assertGreaterThan($days['Plus'], $days['Pro']);
        self::assertLessThanOrEqual(Advent::DAYS_PER_YEAR, $days['Pro']);
    }
}
