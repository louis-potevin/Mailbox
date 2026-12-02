<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\PlanVersions;
use App\Entity\Notification;
use App\Repository\NotificationRepository;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** The notices of the account, from the people who run the service. */
final class NotificationController extends AbstractController
{
    public function __construct(private readonly NotificationRepository $notifications)
    {
    }

    #[Route('/notifications', name: 'app_notifications', methods: ['GET'])]
    public function index(#[CurrentUser] MailUser $user): Response
    {
        $all = $this->notifications->forRecipient($user->getAddress());
        $response = $this->render('notifications/index.html.twig', ['section' => 'notifications', 'notifications' => $all, 'unread' => array_map(static fn (Notification $n): bool => $n->isUnread(), $all)]);
        // Seen once listed; a plan to choose stays marked until answered.
        $seen = false;
        foreach ($all as $notification) {
            if ($notification->isUnread() && !$notification->awaitsChoice()) {
                $notification->readAt = new \DateTimeImmutable();
                $seen = true;
            }
        }
        if ($seen) {
            $this->notifications->save();
        }

        return $response;
    }

    #[Route('/notifications/read', name: 'app_notifications_read', methods: ['POST'])]
    #[IsCsrfTokenValid('notifications')]
    public function readAll(#[CurrentUser] MailUser $user): RedirectResponse
    {
        $this->notifications->readAll($user->getAddress());

        return $this->redirectToRoute('app_notifications', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/settings/plan/keep', name: 'app_plan_keep', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function keep(#[CurrentUser] MailUser $user, PlanVersions $versions, Request $request): RedirectResponse
    {
        try {
            $versions->keepCurrent($user->getAddress());
            $this->addFlash('done', 'You keep your plan, its options and its price. You can still change your mind in Settings › Plan.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_settings_plan', status: Response::HTTP_SEE_OTHER);
    }
}
