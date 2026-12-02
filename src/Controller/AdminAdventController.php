<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Plan;
use App\Repository\AdventGiftRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\PlanRepository;
use App\Seasonal\Advent;
use App\Server\AuditLog;
use App\Server\MailServerAgent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** The Advent calendar: what each door holds, plan by plan. */
#[Route('/admin/advent')]
#[IsGranted('ROLE_ADMIN')]
final class AdminAdventController extends AbstractController
{
    public function __construct(
        private readonly PlanRepository $plans,
        private readonly AdventGiftRepository $gifts,
        private readonly InstanceSettingsRepository $instance,
        private readonly MailServerAgent $agent,
        private readonly AuditLog $audit,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('', name: 'app_admin_advent', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $plans = $this->sold();
        $plan = array_find($plans, static fn (Plan $p): bool => $p->id === $request->query->getInt('plan')) ?? $plans[0] ?? null;

        return $this->page($plans, $plan, null === $plan ? [] : $this->gifts->of($plan), [], []);
    }

    #[Route('/settings', name: 'app_admin_advent_settings', methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function settings(Request $request): RedirectResponse
    {
        $settings = $this->instance->current();
        $settings->adventEnabled = $request->getPayload()->getBoolean('enabled');
        $this->instance->save($settings);
        $this->audit->record('advent.settings', 'instance', ['enabled' => $settings->adventEnabled]);
        $this->addFlash('saved', 'Saved');

        return $this->redirectToRoute('app_admin_advent', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}', name: 'app_admin_advent_plan', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function save(int $id, Request $request): Response
    {
        $plans = $this->sold();
        $plan = array_find($plans, static fn (Plan $p): bool => $p->id === $id) ?? throw new NotFoundHttpException();
        $payload = $request->getPayload();
        if ($payload->has('suggest')) {
            $gifts = Advent::suggest($plan, $this->next($plans, $plan));
            $this->gifts->replace($plan, $gifts);
            $this->audit->record('advent.plan', $plan->name, ['suggested' => true]);
            $this->addFlash('saved', 'Saved');

            return $this->redirectToRoute('app_admin_advent', ['plan' => $plan->id], Response::HTTP_SEE_OTHER);
        }
        $doors = $payload->all('doors');
        $rows = [];
        foreach ($doors as $day => $row) {
            if (\is_int($day) && \is_array($row)) {
                $rows[$day] = $row;
            }
        }
        ['gifts' => $gifts, 'errors' => $errors] = Advent::check($plan, $rows, $plans);
        if ([] !== $errors) {
            return $this->page($plans, $plan, $gifts, $errors, $rows, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->gifts->replace($plan, $gifts);
        $this->audit->record('advent.plan', $plan->name, ['doors' => \count($gifts)]);
        $this->addFlash('saved', 'Saved');

        return $this->redirectToRoute('app_admin_advent', ['plan' => $plan->id], Response::HTTP_SEE_OTHER);
    }

    /** @return list<Plan> the plans sold now, cheapest first */
    private function sold(): array
    {
        $plans = array_values(array_filter($this->plans->ordered(), static fn (Plan $p): bool => $p->active));
        usort($plans, static fn (Plan $a, Plan $b): int => $a->monthly <=> $b->monthly);

        return $plans;
    }

    /** @param list<Plan> $plans */
    private function next(array $plans, Plan $plan): ?Plan
    {
        return array_find($plans, static fn (Plan $p): bool => Advent::better($p, $plan));
    }

    /**
     * @param list<Plan>                         $plans
     * @param array<int, \App\Entity\AdventGift> $gifts
     * @param array<int, string>                 $errors
     * @param array<int, array<string, mixed>>   $rows   what was sent, shown again with its errors
     */
    private function page(array $plans, ?Plan $plan, array $gifts, array $errors, array $rows, int $status = Response::HTTP_OK): Response
    {
        return $this->render('admin/advent.html.twig', [
            'section' => 'advent', 'agent_configured' => $this->agent->isConfigured(), 'domain' => $this->domain,
            'settings' => $this->instance->current(),
            'plans' => $plans, 'plan' => $plan, 'gifts' => $gifts, 'errors' => $errors, 'rows' => $rows,
            'better' => null === $plan ? [] : array_values(array_filter($plans, static fn (Plan $p): bool => Advent::better($p, $plan))),
            'cost' => null === $plan ? null : Advent::cost($plan, $gifts),
            'kinds' => Advent::KINDS, 'ranges' => Advent::RANGES,
        ], new Response(status: $status));
    }
}
