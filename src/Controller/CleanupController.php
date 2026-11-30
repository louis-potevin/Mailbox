<?php

declare(strict_types=1);

namespace App\Controller;

use App\Mail\MailboxCleaner;
use App\Mail\MailboxReader;
use App\Mail\SearchQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * Frees a mailbox quickly: by kind of message, or sender by sender.
 */
final class CleanupController extends AbstractController
{
    /** Searches offered as one-click clean ups. */
    private const array PRESETS = [
        ['has:unsubscribe', 'Newsletters and notifications', 'Messages with an unsubscribe link.', 'lucide:newspaper'],
        ['has:unsubscribe is:unread', 'Newsletters you never opened', 'With an unsubscribe link, still unread.', 'lucide:mail'],
        ['older_than:1y is:unstarred', 'Older than a year', 'Starred messages are kept.', 'lucide:calendar'],
        ['older_than:30d is:read is:unstarred', 'Read, older than 30 days', 'Starred messages are kept.', 'lucide:mail-open'],
        ['larger:5M', 'Larger than 5 MB', 'What takes the most space.', 'lucide:hard-drive'],
    ];

    public function __construct(
        private readonly MailboxReader $reader,
        private readonly MailboxCleaner $cleaner,
    ) {
    }

    #[Route('/cleanup/{path}', name: 'app_cleanup', requirements: ['path' => Requirement::CATCH_ALL], defaults: ['path' => 'INBOX'], methods: ['GET'])]
    public function index(string $path): Response
    {
        $folder = $this->reader->folder($path) ?? throw new NotFoundHttpException();
        $presets = [];
        foreach (self::PRESETS as [$query, $title, $help, $icon]) {
            $rest = trim(str_replace('has:unsubscribe', '', $query));
            $criteria = SearchQuery::parse($rest)->criteria(static fn (): null => null);
            $count = $rest === $query ? $this->cleaner->count($path, $criteria) : $this->cleaner->countNewsletters($path, $criteria);
            $presets[] = ['query' => $query, 'title' => $title, 'help' => $help, 'icon' => $icon, 'count' => $count];
        }

        return $this->render('mailbox/cleanup.html.twig', [
            'view' => 'cleanup',
            'current' => null,
            'label' => null,
            'folders' => $this->reader->folders(),
            'quota' => $this->reader->quota(),
            'target' => $folder,
            'presets' => $presets,
            'report' => $this->cleaner->senders($path),
        ]);
    }

    #[Route('/cleanup/{path}', name: 'app_cleanup_sender', requirements: ['path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function sender(string $path, Request $request): RedirectResponse
    {
        $payload = $request->getPayload();
        if (!$this->isCsrfTokenValid('mail-action', $payload->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        try {
            $done = $this->cleaner->applyToSender($path, $payload->getString('sender'), $payload->getString('action'));
            $this->addFlash('done', $done->canUndo() ? $done : $done->message);
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_cleanup', ['path' => $path], Response::HTTP_SEE_OTHER);
    }
}
