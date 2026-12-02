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
    /** What Stripe says the change costs now, in cents (below 0: a credit). */
    private int $due = 150;
    /** The subscription as Stripe keeps it: its price and metadata. */
    private string $price = 'price_old_m';
    /** @var array<string, string> */
    private array $meta = ['owner' => 'paid@mail.test'];

    /** The key as .env gave it, put back afterwards for the tests that follow. */
    private mixed $stripeKey = null;

    protected function setUp(): void
    {
        $this->stripeKey = $_ENV['STRIPE_SECRET_KEY'] ?? '';
        $_SERVER['STRIPE_SECRET_KEY'] = $_ENV['STRIPE_SECRET_KEY'] = 'sk_test_fake';
        self::bootKernel();
        $container = self::getContainer();
        $container->set('http_client', new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            parse_str((string) ($options['body'] ?? ''), $body);
            $path = (string) parse_url($url, \PHP_URL_PATH);
            $this->stripe[] = [$method, $path, $body];

            if ('POST' === $method && '/v1/subscriptions/sub_1' === $path) {
                $this->price = (string) ($body['items'][0]['price'] ?? $this->price);
                $this->meta = array_filter(array_merge($this->meta, (array) ($body['metadata'] ?? [])), static fn ($v): bool => '' !== $v);
            }
            $subscription = ['id' => 'sub_1', 'status' => 'active', 'customer' => 'cus_1', 'pending_update' => null, 'metadata' => $this->meta, 'items' => ['data' => [['id' => 'si_1', 'price' => ['id' => $this->price, 'recurring' => ['interval' => 'month']], 'current_period_end' => time() + 15 * 86400]]]];

            return new MockResponse((string) json_encode(match (true) {
                str_ends_with($path, '/invoices/create_preview') => ['amount_due' => max(0, $this->due), 'total' => $this->due],
                str_ends_with($path, '/coupons') => ['id' => 'co_1'],
                str_ends_with($path, '/checkout/sessions') => ['url' => 'https://checkout.stripe.test/s'],
                default => $subscription,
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
        $_SERVER['STRIPE_SECRET_KEY'] = $_ENV['STRIPE_SECRET_KEY'] = $this->stripeKey;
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

    public function testOnlyTheAccountsForWhichSomethingChangesAreTold(): void
    {
        self::assertSame(0, $this->change(static function (Plan $p): void {
            [$p->yearly, $p->stripeYearly] = [3600, 'price_new_y'];
        }), 'Both pay monthly or not at all: a new yearly price changes nothing for them.');
        self::assertSame(1, $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [400, 'price_new_m'];
        }), 'A new monthly price: only the account that pays it.');
        $given = $this->subscription('given@mail.test');
        self::assertFalse($given->plan?->isEarlierVersion());
        self::assertSame(400, $given->plan?->monthly);
        self::assertTrue($this->subscription('paid@mail.test')->plan?->isEarlierVersion());
        self::assertCount(1, self::getContainer()->get(NotificationRepository::class)->findBy(['kind' => Notification::PLAN, 'recipient' => 'paid@mail.test']));
        self::assertCount(0, self::getContainer()->get(NotificationRepository::class)->findBy(['recipient' => 'given@mail.test']));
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

    private function discount(int $percent, string $label): void
    {
        $paid = $this->subscription('paid@mail.test');
        [$paid->discountPercent, $paid->discountLabel] = [$percent, $label];
        $this->meta += ['discount_percent' => (string) $percent, 'discount_label' => $label, 'discount_plan' => (string) $this->plan->id];
        $this->em->flush();
        $this->em->clear();
        $this->plan = $this->em->find(Plan::class, $this->plan->id) ?? throw new \LogicException();
    }

    public function testADiscountStaysWithTheNewVersionAndCountsInEveryAmount(): void
    {
        $this->discount(20, 'Noël');
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [500, 'price_new_m'];
        });
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        self::assertSame([240, 400, 20, 'Noël'], [$offer['before'], $offer['after'], $offer['discount'], $offer['label']]);
        self::assertSame(80, PlanVersions::estimate(240, 400, 'month', new \DateTimeImmutable('+15 days 5 hours')), 'Half of 1.60 €, not half of 2 €.');
        $this->versions->update('paid@mail.test', $offer['terms'], PlanVersions::required($offer));
        $paid = $this->subscription('paid@mail.test');
        self::assertSame([500, 20, 400], [$paid->plan?->monthly, $paid->discountPercent, $paid->priceOf($paid->plan ?? throw new \LogicException())]);
        self::assertSame([], array_filter($this->stripe, static fn (array $c): bool => \array_key_exists('discounts', $c[2])), 'The coupon stays on the subscription.');
    }

    public function testARiseThenAFallCostOnlyTheTimeEachPriceWasHad(): void
    {
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [500, 'price_new_m'];
        });
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        $this->versions->update('paid@mail.test', $offer['terms'], PlanVersions::required($offer));
        $this->plan = $this->em->find(Plan::class, $this->plan->id) ?? throw new \LogicException();
        $this->change(static function (Plan $p): void {
            [$p->monthly, $p->stripeMonthly] = [400, 'price_newer_m'];
        });
        $this->due = -50;
        $offer = $this->versions->offer('paid@mail.test') ?? throw new \LogicException();
        self::assertSame([500, 400, 50, null], [$offer['before'], $offer['after'], $offer['credit'], $offer['now']]);
        self::assertSame(['seen', 'price'], PlanVersions::required($offer));
        $this->versions->update('paid@mail.test', $offer['terms'], ['seen', 'price']);
        $changes = array_values(array_filter($this->stripe, static fn (array $c): bool => 'POST' === $c[0] && '/v1/subscriptions/sub_1' === $c[1]));
        self::assertSame(['always_invoice', 'create_prorations'], array_map(static fn (array $c): string => $c[2]['proration_behavior'], $changes), 'The rise is paid now; the fall credits the days left on the next payment.');
        self::assertSame(400, $this->subscription('paid@mail.test')->plan?->monthly);
    }

    public function testTakingAnotherPlanEndsTheDiscountButANewVersionDoesNot(): void
    {
        $this->discount(20, 'Noël');
        $this->change(static function (Plan $p): void {
            $p->quotaMb = 102400;
        });
        $billing = self::getContainer()->get(\App\Billing\Billing::class);
        $billing->handle(['type' => 'customer.subscription.updated', 'data' => ['object' => ['id' => 'sub_1']]]);
        self::assertSame(20, $this->subscription('paid@mail.test')->discountPercent, 'Still the same plan, an earlier version.');
        $pro = new Plan();
        [$pro->name, $pro->monthly, $pro->yearly, $pro->stripeMonthly] = ['Pro', 600, 6000, 'price_pro_m'];
        $this->em->persist($pro);
        $this->em->flush();
        $this->price = 'price_pro_m';
        $billing->handle(['type' => 'customer.subscription.updated', 'data' => ['object' => ['id' => 'sub_1']]]);
        $paid = $this->subscription('paid@mail.test');
        self::assertSame(['Pro', 0], [$paid->plan?->name, $paid->discountPercent]);
        self::assertCount(1, array_filter($this->stripe, static fn (array $c): bool => '' === ($c[2]['discounts'] ?? null)), 'The coupon is taken off in Stripe.');
    }

    public function testSubscribingWhileADiscountRunsKeepsItForever(): void
    {
        [$this->plan->promoPercent, $this->plan->promoLabel, $this->plan->promoStarts, $this->plan->promoEnds] = [25, 'Black Friday', new \DateTimeImmutable('yesterday'), new \DateTimeImmutable('today')];
        $this->em->flush();
        $billing = self::getContainer()->get(\App\Billing\Billing::class);
        $billing->checkout('new@mail.test', $this->plan, 'month', 'fr');
        $coupon = array_values(array_filter($this->stripe, static fn (array $c): bool => '/v1/coupons' === $c[1]))[0][2];
        self::assertSame(['25', 'forever'], [$coupon['percent_off'], $coupon['duration']]);
        $session = array_values(array_filter($this->stripe, static fn (array $c): bool => '/v1/checkout/sessions' === $c[1]))[0][2];
        self::assertSame(['co_1', '25'], [$session['discounts'][0]['coupon'], $session['subscription_data']['metadata']['discount_percent']]);
        $billing->checkout('other@mail.test', $this->plan, 'year', 'fr');
        self::assertCount(1, array_filter($this->stripe, static fn (array $c): bool => '/v1/coupons' === $c[1]), 'One coupon per discount.');
    }

    public function testADiscountRunsOnlyOnItsDays(): void
    {
        $p = new Plan();
        [$p->monthly, $p->promoPercent, $p->promoStarts, $p->promoEnds] = [300, 20, new \DateTimeImmutable('2026-12-20'), new \DateTimeImmutable('2026-12-31')];
        self::assertSame([0, 20, 20, 0], array_map(static fn (string $d): int => $p->promo(new \DateTimeImmutable($d)), ['2026-12-19 23:59', '2026-12-20 00:00', '2026-12-31 23:59', '2027-01-01']));
        self::assertSame(240, Plan::discounted(300, 20));
        $p->successor = new Plan();
        self::assertSame(0, $p->promo(new \DateTimeImmutable('2026-12-25')), 'An earlier version is not sold, with or without discount.');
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
        self::assertSame('create_prorations', $change['proration_behavior'], 'The days left at the higher price are credited on the next payment.');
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
