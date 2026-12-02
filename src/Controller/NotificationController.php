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
    public function readAll(Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $this->notifications->readAll($user->getAddress());

        return $this->back($request);
    }

    /** Read without opening it. */
    #[Route('/notifications/{id}/read', name: 'app_notification_read', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('notifications')]
    public function read(int $id, Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $this->seen($this->notifications->own($user->getAddress(), $id) ?? throw $this->createNotFoundException());

        return $this->back($request);
    }

    /**
     * Opened: read, then where it leads. Only the link stored with the
     * account's own notification, checked again: nothing sent can choose it.
     */
    #[Route('/notifications/{id}/open', name: 'app_notification_open', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('notifications')]
    public function open(int $id, Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $notification = $this->notifications->own($user->getAddress(), $id) ?? throw $this->createNotFoundException();
        $this->seen($notification);
        $link = Notification::PLAN === $notification->kind ? $this->generateUrl('app_plan_update') : Notification::safeLink($notification->link);

        return '' === $link ? $this->back($request) : $this->redirect($link, Response::HTTP_SEE_OTHER);
    }

    private function seen(Notification $notification): void
    {
        if ($notification->isUnread()) {
            $notification->readAt = new \DateTimeImmutable();
            $this->notifications->save($notification);
        }
    }

    /** Back to the page the button was on, when it is a page of this site. */
    private function back(Request $request): RedirectResponse
    {
        $back = $request->getPayload()->getString('back');
        $safe = str_starts_with($back, '/') && !str_starts_with($back, '//') && 1 !== preg_match('/[\s\\\\]/', $back) && mb_strlen($back) <= 2000;

        return $safe ? $this->redirect($back, Response::HTTP_SEE_OTHER) : $this->redirectToRoute('app_notifications', status: Response::HTTP_SEE_OTHER);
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
