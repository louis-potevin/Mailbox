<?php

declare(strict_types=1);

namespace App\Controller;

use App\Compose\ComposeException;
use App\Mail\MailboxReader;
use App\Repository\ScheduledMessageRepository;
use App\Schedule\Scheduler;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** Messages waiting for their moment. */
#[Route('/scheduled')]
final class ScheduledController extends AbstractController
{
    public function __construct(
        private readonly Scheduler $scheduler,
        private readonly ScheduledMessageRepository $messages,
    ) {
    }

    #[Route('', name: 'app_scheduled', methods: ['GET'])]
    public function index(MailboxReader $reader, #[CurrentUser] MailUser $user): Response
    {
        return $this->render('mailbox/scheduled.html.twig', ['view' => 'scheduled', 'current' => null, 'label' => null, 'folders' => $reader->folders(), 'quota' => $reader->quota(), 'messages' => $this->scheduler->list($user->getAddress())]);
    }

    #[Route('/{id}', name: 'app_scheduled_change', requirements: ['id' => '[0-9a-f]{24}'], methods: ['POST'])]
    #[IsCsrfTokenValid('mail-action')]
    public function change(string $id, Request $request, #[CurrentUser] MailUser $user): Response
    {
        $message = $this->messages->own($user->getAddress(), $id) ?? throw new NotFoundHttpException();
        $p = $request->getPayload();
        try {
            if ('cancel' === $p->getString('do')) {
                $this->scheduler->cancel($message) ? $this->addFlash('done', 'Cancelled: the message is in Drafts.') : $this->addFlash('error', 'Too late: this message is leaving.');
            } else {
                $at = $this->scheduler->at($p->getString('at'));
                if (!$this->messages->claim($id, 'waiting')) {
                    throw new ComposeException('Too late: this message is leaving.');
                }
                $this->scheduler->move($message, $at);
                $this->addFlash('done', 'Message scheduled');
            }
        } catch (ComposeException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_scheduled', status: Response::HTTP_SEE_OTHER);
    }
}
