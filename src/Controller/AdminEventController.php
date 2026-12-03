<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\SiteEvent;
use App\Repository\SiteEventRepository;
use App\Seasonal\EventForm;
use App\Seasonal\Seasons;
use App\Server\AuditLog;
use App\Server\MailServerAgent;
use App\Twig\SiteEventExtension;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Administration › Special events: Christmas, Halloween, Black Friday… and their days. */
#[Route('/admin/events')]
#[IsGranted('ROLE_ADMIN')]
final class AdminEventController extends AbstractController
{
    public function __construct(
        private readonly SiteEventRepository $events,
        private readonly MailServerAgent $agent,
        private readonly AuditLog $audit,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('', name: 'app_admin_events', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $today = new \DateTimeImmutable();

        return $this->render('admin/events.html.twig', [
            'section' => 'events', 'agent_configured' => $this->agent->isConfigured(), 'domain' => $this->domain,
            'events' => $this->events->listed($today), 'today' => $today, 'running' => $this->events->current($today),
            'themes' => array_combine(Seasons::THEMES, array_map(static fn (string $t): array => Seasons::days($t, $today), Seasons::THEMES)),
            'preview' => $request->getSession()->get(SiteEventExtension::PREVIEW),
        ]);
    }

    #[Route('/new/{theme}', name: 'app_admin_event_new', requirements: ['theme' => '[a-z]+'], methods: ['GET', 'POST'])]
    #[Route('/{id}', name: 'app_admin_event', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, ?int $id = null, string $theme = 'christmas'): Response
    {
        $event = null === $id ? new SiteEvent($theme) : $this->events->find($id) ?? throw new NotFoundHttpException();
        $errors = [];
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            if (!$this->isCsrfTokenValid('admin', $p->getString('_token'))) {
                throw new NotFoundHttpException();
            }
            try {
                $errors = EventForm::apply($event, $p->all());
            } catch (\InvalidArgumentException) {
                throw new NotFoundHttpException();
            }
            if ([] === $errors) {
                $event->locale = $request->getLocale();
                $this->events->save($event);
                $this->audit->record(null === $id ? 'event.create' : 'event.save', $event->theme, ['from' => $event->starts->format('Y-m-d'), 'to' => $event->ends->format('Y-m-d')]);
                $this->addFlash('saved', 'Saved');

                return $this->redirectToRoute('app_admin_events', status: Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('admin/event.html.twig', [
            'section' => 'events', 'agent_configured' => $this->agent->isConfigured(), 'domain' => $this->domain, 'event' => $event, 'errors' => $errors,
            'themes' => Seasons::THEMES, 'usual' => array_map(static fn (string $t): array => array_map(static fn (\DateTimeImmutable $d): string => $d->format('Y-m-d'), Seasons::days($t, new \DateTimeImmutable())), array_combine(Seasons::THEMES, Seasons::THEMES)),
        ], new Response(status: [] === $errors ? 200 : 422));
    }

    #[Route('/{id}/delete', name: 'app_admin_event_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function delete(int $id): RedirectResponse
    {
        $event = $this->events->find($id) ?? throw new NotFoundHttpException();
        $this->audit->record('event.delete', $event->theme);
        $this->events->remove($event);
        $this->addFlash('done', 'Event deleted');

        return $this->redirectToRoute('app_admin_events', status: Response::HTTP_SEE_OTHER);
    }

    /** Wear a decoration for oneself only, to see it before the day. */
    #[Route('/preview', name: 'app_admin_event_preview', methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function preview(Request $request): RedirectResponse
    {
        $theme = $request->getPayload()->getString('theme');
        if (\in_array($theme, Seasons::THEMES, true)) {
            $request->getSession()->set(SiteEventExtension::PREVIEW, $theme);
        } else {
            $request->getSession()->remove(SiteEventExtension::PREVIEW);
        }

        return $this->redirectToRoute('app_admin_events', status: Response::HTTP_SEE_OTHER);
    }
}
