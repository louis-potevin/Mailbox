<?php

declare(strict_types=1);

namespace App\Controller;

use App\Compose\BodySanitizer;
use App\Compose\ComposeException;
use App\Compose\Composer;
use App\Compose\Draft;
use App\Mail\MailboxReader;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/compose')]
final class ComposeController extends AbstractController
{
    public function __construct(
        private readonly Composer $composer,
        private readonly MailboxReader $reader,
        private readonly UserSettingsRepository $settings,
        private readonly BodySanitizer $sanitizer,
    ) {
    }

    #[Route('', name: 'app_compose', methods: ['GET'])]
    public function new(Request $request): Response
    {
        $settings = $this->settings->forAddress($this->address());
        $query = $request->query;
        if ($query->getInt('reply') > 0 && !$this->canReply($query->getString('path', 'INBOX'))) {
            $this->addFlash('error', 'Restore this message before answering it.');

            return $this->redirectToRoute('app_message', ['uid' => $query->getInt('reply'), 'path' => $query->getString('path', 'INBOX')]);
        }
        try {
            $draft = match (true) {
                $query->getInt('draft') > 0 => $this->composer->load($query->getInt('draft')),
                $query->getInt('reply') > 0 => $this->composer->prefill(
                    \in_array($query->getString('mode'), ['reply', 'all', 'forward'], true) ? $query->getString('mode') : 'reply',
                    $query->getString('path', 'INBOX'),
                    $query->getInt('reply'),
                    $settings,
                ),
                default => $this->composer->blank($settings, $query->getString('to'), $query->getString('subject')),
            };
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }

        return $this->form($draft);
    }

    #[Route('', name: 'app_compose_submit', methods: ['POST'])]
    public function submit(Request $request, RateLimiterFactory $sendMailLimiter): Response
    {
        $this->checkToken($request);
        $draft = Draft::fromRequest($request);
        $settings = $this->settings->forAddress($this->address());
        $action = $request->getPayload()->getString('action');

        try {
            switch ($action) {
                case 'send':
                    if (!$sendMailLimiter->create($this->address())->consume()->isAccepted()) {
                        throw new ComposeException('You have sent many messages in the last hour. Wait a little before sending more.');
                    }
                    $this->composer->send($draft, $settings);
                    $this->addFlash('done', 'Message sent');

                    return $this->redirectAfter($draft);
                case 'save':
                    $draft->draftUid = $this->composer->save($draft, $settings);
                    $this->addFlash('done', 'Draft saved');

                    return $this->redirectToRoute('app_compose', ['draft' => $draft->draftUid], Response::HTTP_SEE_OTHER);
                case 'discard':
                    $this->composer->deleteDraft($draft->draftUid);
                    $this->addFlash('done', 'Draft discarded');

                    return $this->redirectAfter($draft);
            }
        } catch (ComposeException $e) {
            return $this->form($draft, $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        throw new BadRequestHttpException('Unknown action.');
    }

    /**
     * Saves the draft in the background while the user writes (text only:
     * new attachments are saved with the "Save draft" button or on send).
     */
    #[Route('/autosave', name: 'app_compose_autosave', methods: ['POST'])]
    public function autosave(Request $request): JsonResponse
    {
        $this->checkToken($request);
        $draft = Draft::fromRequest($request);
        $draft->uploads = [];
        if ($draft->isEmpty() && null === $draft->draftUid) {
            return new JsonResponse(['draftUid' => null]);
        }
        try {
            $uid = $this->composer->save($draft, $this->settings->forAddress($this->address()));
        } catch (ComposeException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse(['draftUid' => $uid, 'savedAt' => (new \DateTimeImmutable())->format(\DATE_ATOM)]);
    }

    private function canReply(string $path): bool
    {
        return $this->reader->folder($path)?->allowsReply()
            ?? throw new NotFoundHttpException(sprintf('No folder "%s".', $path));
    }

    private function form(Draft $draft, ?string $error = null, int $status = 200): Response
    {
        // Shown again after an error: clean what the browser sent.
        $draft->html = $this->sanitizer->html($draft->html);
        return $this->render('compose/index.html.twig', [
            'draft' => $draft,
            'error' => $error,
            'folders' => $this->reader->folders(),
            'current' => null,
            'view' => 'compose',
            'max_mb' => Composer::MAX_ATTACHMENTS_BYTES / 1024 / 1024,
        ], new Response(status: $status));
    }

    private function redirectAfter(Draft $draft): Response
    {
        if (null !== $draft->replyPath && null !== $draft->replyUid) {
            return $this->redirectToRoute('app_message', ['uid' => $draft->replyUid, 'path' => $draft->replyPath], Response::HTTP_SEE_OTHER);
        }

        return $this->redirectToRoute('app_mailbox', status: Response::HTTP_SEE_OTHER);
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('compose', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
    }

    private function address(): string
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user->getAddress();
    }
}
