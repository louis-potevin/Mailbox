<?php

declare(strict_types=1);

namespace App\Controller;

use App\Mail\FolderView;
use App\Mail\MailboxReader;
use App\Mail\MessageView;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MailboxController extends AbstractController
{
    public function __construct(private readonly MailboxReader $reader)
    {
    }

    #[Route('/', name: 'app_mailbox', methods: ['GET'])]
    public function index(): RedirectResponse
    {
        return $this->redirectToRoute('app_folder', ['path' => 'INBOX']);
    }

    #[Route('/folder/{path}', name: 'app_folder', requirements: ['path' => '.+'], methods: ['GET'])]
    public function folder(string $path, Request $request): Response
    {
        return $this->mailbox($path, $request, null, false);
    }

    #[Route('/message/{uid}/{path}', name: 'app_message', requirements: ['uid' => '\\d+', 'path' => '.+'], methods: ['GET'])]
    public function message(int $uid, string $path, Request $request): Response
    {
        $showImages = $request->query->getBoolean('images');
        try {
            $message = $this->reader->message($path, $uid, $showImages);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }

        // Opened in the reading pane: only the pane is replaced, the list and
        // the folders stay as they are.
        if ('reader' === $request->headers->get('Turbo-Frame')) {
            return $this->render('mailbox/_reader.html.twig', ['message' => $message, 'show_images' => $showImages]);
        }

        return $this->mailbox($path, $request, $message, $showImages);
    }

    private function mailbox(string $path, Request $request, ?MessageView $message, bool $showImages): Response
    {
        $folders = $this->reader->folders();
        $current = array_values(array_filter($folders, static fn (FolderView $f): bool => $f->path === $path))[0] ?? null;
        if (null === $current) {
            throw new NotFoundHttpException(sprintf('No folder "%s".', $path));
        }
        $query = trim($request->query->getString('q'));

        return $this->render('mailbox/index.html.twig', [
            'folders' => $folders,
            'current' => $current,
            'query' => $query,
            'page' => $this->reader->page($path, $request->query->getInt('page', 1), $query),
            'message' => $message,
            'show_images' => $showImages,
        ]);
    }
}
