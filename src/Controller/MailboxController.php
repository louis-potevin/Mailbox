<?php

declare(strict_types=1);

namespace App\Controller;

use App\Mail\MailboxSession;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MailboxController extends AbstractController
{
    #[Route('/', name: 'app_mailbox', methods: ['GET'])]
    public function index(MailboxSession $mailbox): Response
    {
        $folders = $mailbox->client()->getFolders(false);

        return $this->render('mailbox/index.html.twig', [
            'folders' => $folders,
        ]);
    }
}
