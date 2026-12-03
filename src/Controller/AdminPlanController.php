<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\Billing;
use App\Billing\PlanVersions;
use App\Billing\Stripe;
use App\Entity\Plan;
use App\Http\Input;
use App\Repository\InstanceSettingsRepository;
use App\Repository\PlanRepository;
use App\Repository\SubscriptionRepository;
use App\Server\AuditLog;
use App\Server\Changes;
use App\Server\MailServerAgent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

use function Symfony\Component\Translation\t;

/** Administration of plans, subscriptions, and of the legal details. */
#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminPlanController extends AbstractController
{
    private const array LEGAL = ['operatorName', 'operatorStatus', 'operatorAddress', 'operatorPhone', 'publicationDirector', 'hostingProvider', 'mediator', 'governingLaw'];

    public function __construct(
        private readonly Changes $changes,
        private readonly PlanRepository $plans,
        private readonly SubscriptionRepository $subscriptions,
        private readonly InstanceSettingsRepository $instance,
        private readonly MailServerAgent $agent,
        private readonly Stripe $stripe,
        private readonly AuditLog $audit,
        private readonly ValidatorInterface $validator,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('/plans', name: 'app_admin_plans', methods: ['GET'])]
    public function index(): Response
    {
        return $this->section('plans', ['addresses' => $this->agent->isConfigured() ? array_column($this->agent->accounts('', 0, 500)['accounts'], 'address') : [],
            'plans' => $plans = $this->plans->ordered(),
            'versions' => array_combine(array_map(static fn ($p): int => (int) $p->id, $plans), array_map($this->plans->earlierVersions(...), $plans)),
            'settings' => $this->instance->current(),
            'stripe' => $this->stripe->isConfigured(),
            'test' => $this->stripe->isTest(),
            'subscriptions' => array_filter($this->subscriptions->findAll(), static fn ($s): bool => $s->isInForce()),
        ]);
    }

    #[Route('/plans/settings', name: 'app_admin_plans_settings', methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function settings(Request $request): RedirectResponse
    {
        $settings = $this->instance->current();
        $settings->plansEnabled = $request->getPayload()->getBoolean('plans_enabled');
        $settings->currency = strtoupper($request->getPayload()->getString('currency', 'EUR'));
        if (0 < \count($this->validator->validate($settings))) {
            $this->addFlash('error', 'Unknown currency.');

            return $this->back('plans');
        }
        if ($settings->plansEnabled && [] === $this->plans->ordered()) {
            $this->suggest();
        }
        $this->instance->save($settings);
        $this->audit->record('plans.settings', 'instance', ['enabled' => $settings->plansEnabled, 'currency' => $settings->currency]);
        $this->addFlash('saved', 'Saved');

        return $this->back('plans');
    }

    #[Route('/plans/{id}', name: 'app_admin_plan', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[Route('/plans/new', name: 'app_admin_plan_new', methods: ['GET', 'POST'])]
    public function edit(Request $request, Billing $billing, PlanVersions $versions, EntityManagerInterface $em, ?int $id = null): Response
    {
        $plan = null === $id ? new Plan() : $this->plans->find($id) ?? throw new NotFoundHttpException();
        $errors = [];
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            if (!$this->isCsrfTokenValid('admin', $p->getString('_token'))) {
                throw new NotFoundHttpException();
            }
            $before = null === $plan->id ? [] : $em->getUnitOfWork()->getOriginalEntityData($plan);
            $plan->name = trim($p->getString('name'));
            $plan->tagline = trim($p->getString('tagline'));
            // A price that cannot be read is refused, never taken as free.
            foreach (['monthly', 'yearly'] as $field) {
                $cents = self::cents($p->getString($field));
                null === $cents ? $errors[$field] = 'Enter an amount such as 4 or 4.50.' : $plan->{$field} = $cents;
            }
            $plan->quotaMb = Input::int($p, 'quota_mb');
            $plan->spaces = Input::int($p, 'spaces');
            $plan->sendPerHour = Input::int($p, 'send_per_hour');
            $plan->transfers = Input::int($p, 'transfers');
            $plan->receiveMinutes = Input::int($p, 'receive_minutes', 5);
            $plan->aliases = Input::int($p, 'aliases');
            $plan->filters = Input::int($p, 'filters');
            $plan->apiPerHour = Input::int($p, 'api_per_hour');
            $plan->apiPerDay = Input::int($p, 'api_per_day');
            $plan->apiPerMonth = Input::int($p, 'api_per_month');
            $plan->beta = $p->getBoolean('beta');
            $plan->api = $p->getBoolean('api');
            $plan->highlighted = $p->getBoolean('highlighted');
            $plan->active = $p->getBoolean('active');
            $plan->position = Input::int($p, 'position');
            $plan->stripeMonthly = trim($p->getString('stripe_monthly'));
            $plan->stripeYearly = trim($p->getString('stripe_yearly'));
            $plan->promoPercent = Input::int($p, 'promo_percent');
            $plan->promoLabel = trim($p->getString('promo_label'));
            [$plan->promoStarts, $plan->promoEnds] = [self::day($p->getString('promo_starts')), self::day($p->getString('promo_ends'))];
            foreach ($this->validator->validate($plan) as $violation) {
                $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
            }
            if (null !== $this->plans->findOneBy(['name' => $plan->name]) && $this->plans->findOneBy(['name' => $plan->name]) !== $plan) {
                $errors['name'] = 'Another plan has this name.';
            }
            if ($plan->promoPercent > 0 && '' === $plan->promoLabel) {
                $errors['promoLabel'] = 'Name the discount: those who get it see this name.';
            }
            if (null !== $plan->promoStarts && null !== $plan->promoEnds && $plan->promoEnds < $plan->promoStarts) {
                $errors['promoEnds'] = 'The discount must end after it starts.';
            }
            if ($plan->promoPercent > 0 && $plan->isFree()) {
                $errors['promoPercent'] = 'A free plan has no discount.';
            }
            // A Stripe price never changes amount: a new amount needs a new price,
            // or the accounts keeping the earlier version would pay the new one.
            foreach (['monthly' => 'stripeMonthly', 'yearly' => 'stripeYearly'] as $amount => $stripe) {
                if (\array_key_exists($amount, $before) && $before[$amount] !== $plan->{$amount} && '' !== $plan->{$stripe} && $before[$stripe] === $plan->{$stripe}) {
                    $errors[$stripe] = 'The price changed: create a new price in Stripe and enter it here. Accounts that keep the earlier version keep the current one.';
                }
            }
            if ([] === $errors) {
                $changes = $this->changes->of($plan);
                $kept = $versions->keep($plan, $before, $this->getUser()?->getUserIdentifier() ?? '');
                $this->plans->save($plan);
                $billing->applyToAll($plan);
                $this->audit->record('plan.save', $plan->name, $changes);
                $this->addFlash('saved', 0 === $kept ? 'Saved' : t('Saved. {n, plural, one {# account keeps} other {# accounts keep}} the earlier version until they choose: they were told.', ['n' => $kept]));

                return $this->back('plans');
            }
        }

        return $this->section('plan', ['plan' => $plan, 'errors' => $errors, 'settings' => $this->instance->current()], [] === $errors ? 200 : 422);
    }

    /** A plan nobody has any more. */
    #[Route('/plans/{id}/delete', name: 'app_admin_plan_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function delete(int $id, SubscriptionRepository $subscriptions): RedirectResponse
    {
        $plan = $this->plans->find($id) ?? throw new NotFoundHttpException();
        if (null !== $subscriptions->findOneBy(['plan' => $plan])) {
            $this->addFlash('error', 'Accounts have this plan: give them another one first, or hide it.');
        } elseif ($plan->id === $this->plans->free()?->id) {
            $this->addFlash('error', 'This is the plan of accounts without another: it stays.');
        } else {
            $this->audit->record('plan.delete', $plan->name);
            $this->plans->remove($plan);
            $this->addFlash('done', 'Plan deleted');
        }

        return $this->back('plans');
    }

    #[Route('/plans/give', name: 'app_admin_plan_give', methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function give(Request $request, Billing $billing): RedirectResponse
    {
        $p = $request->getPayload();
        $address = mb_strtolower(trim($p->getString('address')));
        $plan = Input::int($p, 'plan') > 0 ? $this->plans->find(Input::int($p, 'plan')) : null;
        $until = \DateTimeImmutable::createFromFormat('!Y-m-d', $p->getString('until')) ?: null;
        try {
            if ('' !== trim($p->getString('until')) && null === $until) {
                throw new \InvalidArgumentException('Enter a real day.');
            }
            if (null !== $until && $until < new \DateTimeImmutable('today')) {
                throw new \InvalidArgumentException('The end must be today or later.');
            }
            if (false === filter_var($address, \FILTER_VALIDATE_EMAIL) || !str_ends_with($address, '@'.$this->domain)) {
                throw new \InvalidArgumentException('Enter a valid address.');
            }
            if ($this->agent->isConfigured() && !array_any($this->agent->accounts($address, 0, 50)['accounts'], static fn (array $a): bool => $a['address'] === $address)) {
                throw new \InvalidArgumentException('No account has this address.');
            }
            $billing->give($address, $plan, $until);
            $this->audit->record('plan.give', $address, ['plan' => $plan->name ?? 'none', 'until' => $until?->format('Y-m-d')]);
            $this->addFlash('saved', 'Saved');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->back('plans');
    }

    #[Route('/legal', name: 'app_admin_legal', methods: ['GET', 'POST'])]
    public function legal(Request $request): Response
    {
        $settings = $this->instance->current();
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            if (!$this->isCsrfTokenValid('admin', $p->getString('_token'))) {
                throw new NotFoundHttpException();
            }
            foreach (self::LEGAL as $field) {
                $settings->{$field} = trim($p->getString($field));
            }
            if (0 === \count($this->validator->validate($settings))) {
                $changes = $this->changes->of($settings);
                $this->instance->save($settings);
                $this->audit->record('legal.update', 'instance', $changes);
                $this->addFlash('saved', 'Saved');

                return $this->back('legal');
            }
            $this->addFlash('error', 'One of these texts is too long.');
        }

        return $this->section('legal', ['settings' => $settings]);
    }

    /** A start, to be changed: nothing is sold until prices have a Stripe identifier. */
    private function suggest(): void
    {
        foreach ([
            ['Free', 'For one mailbox, simply.', 0, 0, 2048, [0, 0, 60, 0, 5], 30, [100, 1000, 10000], false, false],
            ['Plus', 'For several addresses, kept apart.', 300, 3000, 51200, [5, 5, 5, 10, 50], 200, [1000, 10000, 200000], true, true],
            ['Pro', 'For those who live in their mail.', 600, 6000, 512000, [25, 25, 1, 50, 500], 500, [5000, 50000, 1000000], true, false],
        ] as $i => [$name, $tagline, $monthly, $yearly, $quota, $counts, $send, $rates, $beta, $highlighted]) {
            $plan = new Plan();
            [$plan->name, $plan->tagline, $plan->monthly, $plan->yearly, $plan->quotaMb, $plan->sendPerHour, $plan->beta, $plan->highlighted, $plan->position] = [$name, $tagline, $monthly, $yearly, $quota, $send, $beta, $highlighted, $i];
            [$plan->spaces, $plan->transfers, $plan->receiveMinutes, $plan->aliases, $plan->filters] = $counts;
            [$plan->apiPerHour, $plan->apiPerDay, $plan->apiPerMonth] = $rates;
            $this->plans->save($plan);
        }
    }

    /** An amount typed by the administration, in cents: 0 when empty, null when it cannot be read. */
    public static function cents(string $amount): ?int
    {
        if ('' === trim($amount)) {
            return 0;
        }

        return 1 === preg_match('/^(\d{1,5})(?:[.,](\d{1,2}))?$/', trim($amount), $m) ? (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0') : null;
    }

    /** A day typed in a date field (YYYY-MM-DD), or null when empty or not a real day. */
    private static function day(string $value): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($value));

        return false !== $day && $day->format('Y-m-d') === trim($value) ? $day : null;
    }

    private function back(string $section): RedirectResponse
    {
        return $this->redirectToRoute('app_admin_'.$section, status: Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function section(string $section, array $context, int $status = 200): Response
    {
        return $this->render('admin/'.$section.'.html.twig', $context + ['section' => 'plan' === $section ? 'plans' : $section, 'agent_configured' => $this->agent->isConfigured(), 'domain' => $this->domain], new Response(status: $status));
    }
}
