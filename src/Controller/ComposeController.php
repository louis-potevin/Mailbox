<?php

declare(strict_types=1);

namespace App\Controller;

use App\Beta\Feature;
use App\Beta\Features;
use App\Billing\SendLimit;
use App\Compose\AddressList;
use App\Compose\BodySanitizer;
use App\Compose\ComposeException;
use App\Compose\Composer;
use App\Compose\Draft;
use App\Entity\FollowUp;
use App\Http\Input;
use App\Mail\FollowUps;
use App\Mail\MailboxReader;
use App\Repository\UserSettingsRepository;
use App\Schedule\Scheduler;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/compose')]
final class ComposeController extends AbstractController
{
    public function __construct(
        private readonly Composer $composer,
        private readonly MailboxReader $reader,
        private readonly UserSettingsRepository $settings,
        private readonly BodySanitizer $sanitizer,
        private readonly TranslatorInterface $translator,
        private readonly Scheduler $scheduler,
        private readonly Features $features,
        private readonly FollowUps $followUps,
    ) {
    }

    #[Route('', name: 'app_compose', methods: ['GET'])]
    public function new(Request $request): Response
    {
        $settings = $this->settings->forAddress($this->owner());
        $query = $request->query;
        if (Input::int($query, 'reply') > 0 && !$this->canReply($query->getString('path', 'INBOX'))) {
            $this->addFlash('error', 'Restore this message before answering it.');

            return $this->redirectToRoute('app_message', ['uid' => Input::int($query, 'reply'), 'path' => $query->getString('path', 'INBOX')]);
        }
        try {
            $draft = match (true) {
                Input::int($query, 'draft') > 0 => $this->composer->load(Input::int($query, 'draft')),
                Input::int($query, 'reply') > 0 => $this->composer->prefill(
                    \in_array($query->getString('mode'), ['reply', 'all', 'forward'], true) ? $query->getString('mode') : 'reply',
                    $query->getString('path', 'INBOX'),
                    Input::int($query, 'reply'),
                    $settings,
                ),
                default => $this->composer->blank($settings, $query->getString('to'), $query->getString('subject')),
            };
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }

        return $this->form($draft, self::variant((string) $request->headers->get('Turbo-Frame')));
    }

    #[Route('', name: 'app_compose_submit', methods: ['POST'])]
    public function submit(Request $request, SendLimit $sendLimit): Response
    {
        $this->checkToken($request);
        $draft = Draft::fromRequest($request);
        $settings = $this->settings->forAddress($this->owner());
        $action = $request->getPayload()->getString('action');
        $later = $request->getPayload()->getString('schedule');
        if ('' !== $later) {
            $action = 'schedule';
        }
        $variant = self::variant($request->getPayload()->getString('variant'));
        $sent = false;

        try {
            switch ($action) {
                case 'send':
                    if (!$sendLimit->allows($this->owner(), \count(AddressList::parse($draft->to.','.$draft->cc.','.$draft->bcc)[0]))) {
                        throw new ComposeException('You have sent many messages in the last hour. Wait a little before sending more.');
                    }
                    $messageId = $this->composer->send($draft, $settings);
                    // "Never" sends an empty value: no number, no reminder.
                    $days = Input::int($request->getPayload(), 'follow_up');
                    if (\in_array($days, FollowUp::DAYS, true) && '' !== $messageId) {
                        $this->followUps->remind($messageId, $days);
                    }
                    $sent = true;
                    $done = 'Message sent';
                    break;
                case 'schedule':
                    if (!$this->canSchedule()) {
                        throw new ComposeException('Sending later is not available.');
                    }
                    $at = $this->scheduler->at('' !== $later ? $later : $request->getPayload()->getString('schedule_at'));
                    if (!$sendLimit->allows($this->owner(), \count(AddressList::parse($draft->to.','.$draft->cc.','.$draft->bcc)[0]))) {
                        throw new ComposeException('You have sent many messages in the last hour. Wait a little before sending more.');
                    }
                    $this->scheduler->schedule($draft, $settings, $this->owner(), $at);
                    $done = 'Message scheduled';
                    break;
                case 'save':
                    if ($draft->isEmpty() && null === $draft->draftUid) {
                        $done = null;
                        break;
                    }
                    $this->composer->save($draft, $settings);
                    $done = 'Draft saved';
                    break;
                case 'discard':
                    $done = $this->composer->discard($draft->draftUid) ?? 'Draft discarded';
                    break;
                default:
                    throw new BadRequestHttpException('Unknown action.');
            }
        } catch (ComposeException $e) {
            // The page is closed: nobody would see the error. Nothing written is lost.
            if ('send' === $action && $request->getPayload()->getBoolean('leaving')) {
                $this->composer->save($draft, $settings);

                return new Response(status: Response::HTTP_NO_CONTENT);
            }

            return $this->form($draft, $variant, $this->translator->trans($e->getMessage(), $e->parameters), Response::HTTP_UNPROCESSABLE_ENTITY, $request);
        }

        // In place (dock or inline): close the form, tell what happened, and
        // show the new message in its conversation.
        if ('page' !== $variant && TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('compose/done.stream.html.twig', [
                'form_id' => $request->getPayload()->getString('form_id'),
                'done' => $done,
                'reload' => $sent && null !== $draft->replyUid ? ['uid' => $draft->replyUid, 'path' => $draft->replyPath] : null,
                'drafts' => $this->reader->special('\\Drafts'),
                'gone' => 'save' === $action ? null : $draft->draftUid,
            ]);
        }
        if (null !== $done) {
            $this->addFlash('done', $done);
        }

        return $this->redirectAfter($draft);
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
            $uid = $this->composer->save($draft, $this->settings->forAddress($this->owner()));
        } catch (ComposeException $e) {
            return new JsonResponse(['error' => $this->translator->trans($e->getMessage(), $e->parameters)], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Its files are now in the new draft: the former one is gone.
        $kept = null !== $draft->sourceUid && [] !== $draft->keep ? array_column($this->composer->load($uid)->sourceAttachments, 'index') : [];

        return new JsonResponse(['draftUid' => $uid, 'kept' => $kept, 'sourcePath' => $this->reader->special('\\Drafts')?->path, 'savedAt' => new \DateTimeImmutable()->format(\DATE_ATOM)]);
    }

    /** Not for mailboxes held elsewhere: their server would have to do it. */
    private function canSchedule(): bool
    {
        $user = $this->getUser();

        return $user instanceof MailUser && null === $user->space() && $this->scheduler->isAvailable() && $this->features->isOn(Feature::Schedule, $user->getAddress());
    }

    private function canReply(string $path): bool
    {
        return $this->reader->folder($path)?->allowsReply()
            ?? throw new NotFoundHttpException(\sprintf('No folder "%s".', $path));
    }

    private function form(Draft $draft, string $variant, ?string $error = null, int $status = 200, ?Request $request = null): Response
    {
        // Shown again after an error: clean what the browser sent.
        $draft->html = $this->sanitizer->html($draft->html);
        $draft->quote = $this->sanitizer->html($draft->quote);
        $context = [
            'draft' => $draft,
            'error' => $error,
            'variant' => $variant,
            'folders' => $this->reader->folders(),
            'current' => null,
            'view' => 'compose',
            'moments' => $this->canSchedule() ? $this->scheduler->suggestions() : [],
            'senders' => $this->composer->senders(),
            'signatures' => $this->composer->signatures($this->settings->forAddress($this->owner())),
            'max_mb' => Composer::MAX_ATTACHMENTS_BYTES / 1024 / 1024,
        ];
        if (null !== $request && 'page' !== $variant && TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            // The form that was sent comes back where it was, with the error.
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('compose/error.stream.html.twig', $context + ['form_id' => $request->getPayload()->getString('form_id')], new Response(status: $status));
        }

        return $this->render('page' === $variant ? 'compose/index.html.twig' : 'compose/frame.html.twig', $context, new Response(status: $status));
    }

    /** Where the form is shown: the dock, under a message, or its own page. */
    private static function variant(string $name): string
    {
        return match ($name) {
            'compose-dock', 'dock' => 'dock',
            'reply', 'inline' => 'inline',
            default => 'page',
        };
    }

    private function redirectAfter(Draft $draft): RedirectResponse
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

    /** Owner of what is shown: the account, or the space being used. */
    private function owner(): string
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user->dataKey();
    }
}
