<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Billing\PlanVersions;
use App\Entity\InstanceSettings;
use App\Entity\Notification;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Repository\NotificationRepository;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * A plan changed while accounts have it: they keep what they agreed to,
 * until they take the new version after confirming every change. The
 * checks are made here, on the server, whatever the page sent.
 */
final class PlanVersionsTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private PlanVersions $versions;
    /** @var list<array{string, string, array<string, mixed>}> */
    private array $stripe = [];
    private Plan $plan;
    /** What Stripe says the change costs now, in cents. */
    private int $due = 150;

    protected function setUp(): void
    {
        $_SERVER['STRIPE_SECRET_KEY'] = $_ENV['STRIPE_SECRET_KEY'] = 'sk_test_fake';
        self::bootKernel();
        $container = self::getContainer();
        $container->set('http_client', new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            parse_str((string) ($options['body'] ?? ''), $body);
            $path = (string) parse_url($url, \PHP_URL_PATH);
            $this->stripe[] = [$method, $path, $body];

            return new MockResponse((string) json_encode(match (true) {
                str_ends_with($path, '/invoices/create_preview') => ['amount_due' => $this->due],
                'GET' === $method => ['id' => 'sub_1', 'items' => ['data' => [['id' => 'si_1', 'price' => ['id' => 'price_old_m', 'recurring' => ['interval' => 'month']]]]], 'customer' => 'cus_1', 'status' => 'active'],
                default => ['id' => 'sub_1', 'status' => 'active', 'customer' => 'cus_1', 'pending_update' => null, 'items' => ['data' => [['id' => 'si_1', 'price' => ['id' => (string) ($body['items'][0]['price'] ?? ''), 'recurring' => ['interval' => 'month']], 'current_period_end' => time() + 15 * 86400]]]],
            }));
        }));
        $this->em = $container->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schema = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
        $settings = new InstanceSettings();
        $settings->plansEnabled = true;
        $this->em->persist($settings);
        $this->plan = new Plan();
        [$this->plan->name, $this->plan->monthly, $this->plan->yearly, $this->plan->quotaMb, $this->plan->spaces, $this->plan->stripeMonthly, $this->plan->stripeYearly] = ['Plus', 300, 3000, 51200, 5, 'price_old_m', 'price_old_y'];
        $this->em->persist($this->plan);
        foreach (['paid@mail.test' => 'active', 'given@mail.test' => 'given'] as $owner => $status) {
            $s = new Subscription($owner);
            [$s->plan, $s->status, $s->periodEnd] = [$this->plan, $status, new \DateTimeImmutable('+15 days')];
            if ('active' === $status) {
                [$s->subscriptionId, $s->customerId] = ['sub_1', 'cus_1'];
            }
            $this->em->persist($s);
        }
        $this->em->flush();
        $this->versions = $container->get(PlanVersions::class);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['STRIPE_SECRET_KEY'], $_ENV['STRIPE_SECRET_KEY']);
        parent::tearDown();
    }

    /** What the administration does: change the plan, then save it. */
    private function change(callable $edit): int
    {
        $before = $this->em->getUnitOfWork()->getOriginalEntityData($this->plan);
        $edit($this->plan);
        $kept = $this->versions->keep($this->plan, $before, 'admin@mail.test');
        $this->em->flush();

        return $kept;
    }

    private function subscription(string $owner): Subscription
    {
        $this->em->clear();

        return self::getContainer()->get(SubscriptionRepository::class)->forOwner($owner) ?? throw new \LogicException();
    }

    public function testAccountsKeepWhatTheyAgreedToAndAreTold(): void
    {
        self::assertSame(2, $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly, $p->quotaMb, $p->spaces] = [500, 'price_new_m', 102400, 3];
        }));
        $paid = $this->subscription('paid@mail.test');
        self::assertTrue($paid->plan?->isEarlierVersion());
        self::assertSame([300, 'price_old_m', 51200, 5], [$paid->plan->monthly, $paid->plan->stripeMonthly, $paid->plan->quotaMb, $paid->plan->spaces]);
        self::assertSame([500, 102400, 2], [$paid->plan->successor?->monthly, $paid->plan->successor?->quotaMb, $paid->plan->successor?->version]);
        self::assertFalse($paid->plan->active, 'An earlier version is never sold.');
        $notices = self::getContainer()->get(NotificationRepository::class)->findBy(['kind' => Notification::PLAN]);
        self::assertCount(2, $notices);
        self::assertTrue($notices[0]->awaitsChoice());
    }

    public function testAChangeOfWordsMakesNoNewVersion(): void
    {
        self::assertSame(0, $this->change(static function (Plan $p): void {
            [$p->tagline, $p->position, $p->highlighted] = ['Nouvelle phrase', 4, true];
        }));
        self::assertFalse($this->subscription('paid@mail.test')->plan?->isEarlierVersion());
    }

    public function testNothingChangesWithoutEveryConfirmationOrWithOldTerms(): void
    {
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly, $p->spaces] = [500, 'price_new_m', 3];
        });
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        self::assertSame(['seen', 'less', 'pay'], PlanVersions::required($offer));
        foreach ([['seen'], ['seen', 'less'], ['seen', 'pay'], []] as $missing) {
            try {
                $this->versions->update('paid@mail.test', $offer['terms'], $missing);
                self::fail('Accepted without every confirmation: '.implode(',', $missing));
            } catch (\InvalidArgumentException) {
            }
        }
        try {
            $this->versions->update('paid@mail.test', str_repeat('0', 64), ['seen', 'less', 'pay']);
            self::fail('Accepted terms the person did not see.');
        } catch (\InvalidArgumentException) {
        }
        self::assertSame([], array_filter($this->stripe, static fn (array $c): bool => 'POST' === $c[0] && str_starts_with($c[1], '/v1/subscriptions/')), 'Stripe was not asked to change anything.');
        self::assertTrue($this->subscription('paid@mail.test')->plan?->isEarlierVersion());
    }

    public function testAHigherPriceIsPaidBeforeTheUpdate(): void
    {
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [500, 'price_new_m'];
        });
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        self::assertSame([150, true], [$offer['now'], $offer['exact']]);
        self::assertNull($this->versions->update('paid@mail.test', $offer['terms'], ['seen', 'pay']));
        $change = array_values(array_filter($this->stripe, static fn (array $c): bool => 'POST' === $c[0] && '/v1/subscriptions/sub_1' === $c[1]))[0][2];
        self::assertSame(['price_new_m', 'always_invoice', 'pending_if_incomplete'], [$change['items'][0]['price'], $change['proration_behavior'], $change['payment_behavior']]);
        $paid = $this->subscription('paid@mail.test');
        self::assertFalse($paid->plan?->isEarlierVersion());
        self::assertSame(500, $paid->plan?->monthly);
    }

    public function testLessThanOneEuroIsAddedToTheNextPaymentInstead(): void
    {
        $this->due = 99;
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [500, 'price_new_m'];
        });
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        self::assertTrue($offer['later']);
        self::assertSame(['seen', 'later'], PlanVersions::required($offer));
        try {
            $this->versions->update('paid@mail.test', $offer['terms'], ['seen', 'pay']);
            self::fail('Agreeing to pay now is not agreeing to pay later.');
        } catch (\InvalidArgumentException) {
        }
        self::assertNull($this->versions->update('paid@mail.test', $offer['terms'], ['seen', 'later']));
        $change = array_values(array_filter($this->stripe, static fn (array $c): bool => 'POST' === $c[0] && '/v1/subscriptions/sub_1' === $c[1]))[0][2];
        self::assertSame(['create_prorations', 'allow_incomplete'], [$change['proration_behavior'], $change['payment_behavior']]);
        self::assertSame(500, $this->subscription('paid@mail.test')->plan?->monthly);
    }

    public function testOneEuroOrMoreIsChargedNow(): void
    {
        $this->due = 100;
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [500, 'price_new_m'];
        });
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        self::assertSame(['seen', 'pay'], PlanVersions::required($offer));
    }

    public function testOnlyTheRestOfThePeriodIsCharged(): void
    {
        $now = new \DateTimeImmutable('2026-12-15 12:00');
        // Half a month left of 3 € → 5 €: about 1 €, not 2 €.
        self::assertEqualsWithDelta(100, PlanVersions::estimate(300, 500, 'month', $now->modify('+15 days 5 hours'), $now), 2);
        self::assertSame(200, PlanVersions::estimate(300, 500, 'month', $now->modify('+31 days'), $now), 'Never more than the whole difference.');
        self::assertSame(0, PlanVersions::estimate(300, 500, 'month', $now->modify('-1 day'), $now));
        self::assertEqualsWithDelta(1000, PlanVersions::estimate(3000, 5000, 'year', $now->modify('+6 months'), $now), 15);
    }

    public function testALowerPriceIsTheNextPaymentWithNothingChargedNow(): void
    {
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [200, 'price_new_m'];
        });
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        self::assertSame(['seen', 'price'], PlanVersions::required($offer));
        self::assertNull($offer['now']);
        $this->versions->update('paid@mail.test', $offer['terms'], ['seen', 'price']);
        $change = array_values(array_filter($this->stripe, static fn (array $c): bool => 'POST' === $c[0] && '/v1/subscriptions/sub_1' === $c[1]))[0][2];
        self::assertSame('none', $change['proration_behavior']);
        self::assertSame(200, $this->subscription('paid@mail.test')->plan?->monthly);
    }

    public function testAPlanOfferedOnlyMovesItsOptions(): void
    {
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly, $p->quotaMb] = [500, 'price_new_m', 102400];
        });
        $offer = $this->versions->offer('given@mail.test') ?? throw new \LogicException();
        self::assertSame(['seen'], PlanVersions::required($offer));
        $this->versions->update('given@mail.test', $offer['terms'], ['seen']);
        self::assertSame(102400, $this->subscription('given@mail.test')->plan?->quotaMb);
        self::assertSame([], array_filter($this->stripe, static fn (array $c): bool => 'POST' === $c[0] && str_starts_with($c[1], '/v1/')), 'Nothing is charged for a plan offered.');
    }

    public function testKeepingAnswersTheNoticeAndLeavesTheChoiceOpen(): void
    {
        $this->change(static function (Plan $p): void {
            $p->quotaMb = 102400;
        });
        $this->versions->keepCurrent('paid@mail.test');
        $notice = self::getContainer()->get(NotificationRepository::class)->findOneBy(['recipient' => 'paid@mail.test']);
        self::assertSame('kept', $notice?->answer);
        self::assertNotNull($this->versions->offer('paid@mail.test'), 'The new version can still be taken later.');
        self::assertSame(51200, $this->subscription('paid@mail.test')->plan?->quotaMb);
    }
}
