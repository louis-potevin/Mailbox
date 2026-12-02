<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Input;
use App\Notification\Notifier;
use App\Repository\NotificationRepository;
use App\Repository\PlanRepository;
use App\Server\AgentException;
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

use function Symfony\Component\Translation\t;

/** Administration › Notifications: writing to accounts, and what was sent. */
#[Route('/admin/notifications')]
#[IsGranted('ROLE_ADMIN')]
final class AdminNotificationController extends AbstractController
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly PlanRepository $plans,
        private readonly MailServerAgent $agent,
        private readonly AuditLog $audit,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('', name: 'app_admin_notifications', methods: ['GET', 'POST'])]
    public function index(Request $request, Notifier $notifier): Response
    {
        $p = $request->getPayload();
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('admin', $p->getString('_token'))) {
                throw new NotFoundHttpException();
            }
            try {
                $plan = 'plan' === $p->getString('audience') ? $this->plans->find(Input::int($p, 'plan')) ?? throw new \InvalidArgumentException('Choose a plan.') : null;
                $recipients = $notifier->recipients($p->getString('audience'), $plan, $p->getString('address'));
                $batch = $notifier->send($recipients, $p->getString('title'), $p->getString('body'), $p->getString('level', 'info'), $p->getString('link'), $this->getUser()?->getUserIdentifier() ?? '', $p->getBoolean('mail'));
                $this->audit->record('notification.send', $p->getString('audience'), ['batch' => $batch, 'recipients' => \count($recipients), 'title' => mb_substr($p->getString('title'), 0, 60)]);
                $this->addFlash('done', t('Sent to {n, plural, one {# account} other {# accounts}}', ['n' => \count($recipients)]));

                return $this->redirectToRoute('app_admin_notifications', status: Response::HTTP_SEE_OTHER);
            } catch (\InvalidArgumentException|AgentException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('admin/notifications.html.twig', [
            'section' => 'notifications', 'agent_configured' => $this->agent->isConfigured(), 'domain' => $this->domain,
            'plans' => $this->plans->ordered(), 'sent' => $this->notifications->batches(), 'error' => $error, 'form' => $p->all(),
        ], new Response(status: null === $error ? 200 : 422));
    }

    #[Route('/{batch}/delete', name: 'app_admin_notification_delete', requirements: ['batch' => '[0-9a-f]{16}'], methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function delete(string $batch): RedirectResponse
    {
        $removed = $this->notifications->removeBatch($batch);
        $this->audit->record('notification.delete', $batch, ['removed' => $removed]);
        $this->addFlash('done', 'Notification taken back');

        return $this->redirectToRoute('app_admin_notifications', status: Response::HTTP_SEE_OTHER);
    }
}
