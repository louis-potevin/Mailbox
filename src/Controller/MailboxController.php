<?php

declare(strict_types=1);

namespace App\Controller;

use App\Mail\MailboxReader;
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
        $folders = $this->reader->folders();
        $current = null;
        foreach ($folders as $folder) {
            if ($folder->path === $path) {
                $current = $folder;
            }
        }
        if (null === $current) {
            throw new NotFoundHttpException(sprintf('No folder "%s".', $path));
        }

        return $this->render('mailbox/folder.html.twig', [
            'folders' => $folders,
            'current' => $current,
            'page' => $this->reader->page($path, $request->query->getInt('page', 1)),
        ]);
    }

    #[Route('/message/{uid}/{path}', name: 'app_message', requirements: ['uid' => '\d+', 'path' => '.+'], methods: ['GET'])]
    public function message(int $uid, string $path, Request $request): Response
    {
        $showImages = $request->query->getBoolean('images');
        try {
            $message = $this->reader->message($path, $uid, $showImages);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        $folders = $this->reader->folders();

        return $this->render('mailbox/message.html.twig', [
            'folders' => $folders,
            'current' => array_values(array_filter($folders, static fn ($f) => $f->path === $path))[0] ?? null,
            'message' => $message,
            'show_images' => $showImages,
        ]);
    }
}
