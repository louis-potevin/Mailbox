<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Note;
use App\News\News;
use App\Repository\InstanceSettingsRepository;
use App\Repository\NoteRepository;
use App\Server\AuditLog;
use App\Server\MailServerAgent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Release notes of this instance. */
#[Route('/admin/news')]
#[IsGranted('ROLE_ADMIN')]
final class AdminNewsController extends AbstractController
{
    public function __construct(
        private readonly NoteRepository $notes,
        private readonly InstanceSettingsRepository $instance,
        private readonly News $news,
        private readonly AuditLog $audit,
        private readonly MailServerAgent $agent,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('', name: 'app_admin_news', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('admin', $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $settings = $this->instance->current();
            $settings->productNews = $request->getPayload()->getBoolean('product_news');
            $this->instance->save($settings);
            $this->news->changed();
            $this->addFlash('done', 'Settings saved');

            return $this->redirectToRoute('app_admin_news', status: Response::HTTP_SEE_OTHER);
        }

        return $this->section('news', ['notes' => $this->notes->newestFirst(), 'settings' => $this->instance->current()]);
    }

    #[Route('/new', name: 'app_admin_note_new', methods: ['GET', 'POST'])]
    #[Route('/{id}', name: 'app_admin_note', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function note(Request $request, ValidatorInterface $validator, ?int $id = null): Response
    {
        $note = null === $id ? new Note() : ($this->notes->find($id) ?? throw new NotFoundHttpException());
        $errors = [];
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            if (!$this->isCsrfTokenValid('admin', $p->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $note->date = \DateTimeImmutable::createFromFormat('!Y-m-d', $p->getString('date')) ?: $note->date;
            $note->kind = $p->getString('kind');
            foreach (['titleFr', 'titleEn', 'textFr', 'textEn'] as $field) {
                $note->{$field} = trim($p->getString($field));
            }
            foreach ($validator->validate($note) as $violation) {
                $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
            }
            if ([] === $errors) {
                $this->notes->save($note);
                $this->news->changed();
                $this->audit->record('news.save', $note->titleFr);
                $this->addFlash('done', 'Note saved');

                return $this->redirectToRoute('app_admin_news', status: Response::HTTP_SEE_OTHER);
            }
        }

        return $this->section('note', ['note' => $note, 'errors' => $errors], [] === $errors ? 200 : 422);
    }

    #[Route('/{id}/delete', name: 'app_admin_note_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('admin')]
    public function delete(int $id): Response
    {
        $note = $this->notes->find($id);
        if (null !== $note) {
            $this->audit->record('news.delete', $note->titleFr);
            $this->notes->remove($note);
            $this->news->changed();
        }

        return $this->redirectToRoute('app_admin_news', status: Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function section(string $template, array $context, int $status = 200): Response
    {
        return $this->render('admin/'.$template.'.html.twig', $context + ['section' => 'news', 'domain' => $this->domain, 'agent_configured' => $this->agent->isConfigured()], new Response(status: $status));
    }
}
