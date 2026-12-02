<?php

declare(strict_types=1);

namespace App\Controller;

use App\Compose\BodySanitizer;
use App\Entity\ReplyTemplate;
use App\Mail\MailboxReader;
use App\Repository\ReplyTemplateRepository;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Templates: texts kept in the settings and put into a message from the
 * compose window. They belong to the person, whichever mailbox they write from.
 */
#[Route('/settings/templates')]
final class TemplateController extends AbstractController
{
    public function __construct(
        private readonly ReplyTemplateRepository $templates,
        private readonly BodySanitizer $sanitizer,
        private readonly ValidatorInterface $validator,
        private readonly MailboxReader $reader,
    ) {
    }

    #[Route('', name: 'app_settings_templates', methods: ['GET'])]
    public function index(#[CurrentUser] MailUser $user): Response
    {
        return $this->page(['templates' => $this->templates->forOwner($user->getAddress()), 'template' => null]);
    }

    #[Route('/new', name: 'app_settings_template_new', methods: ['GET', 'POST'])]
    #[Route('/{id}', name: 'app_settings_template', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, #[CurrentUser] MailUser $user, ?int $id = null): Response
    {
        $template = null === $id ? new ReplyTemplate($user->getAddress()) : ($this->templates->own($user->getAddress(), $id) ?? throw new NotFoundHttpException());
        $errors = [];
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            if (!$this->isCsrfTokenValid('settings', $p->getString('_token'))) {
                throw new BadRequestHttpException('Invalid CSRF token.');
            }
            if ('delete' === $p->getString('do') && null !== $template->id) {
                $this->templates->remove($template);
                $this->addFlash('done', 'Template deleted');

                return $this->redirectToRoute('app_settings_templates', status: Response::HTTP_SEE_OTHER);
            }
            $template->name = trim($p->getString('name'));
            $template->subject = trim((string) preg_replace('/[\r\n\t]+/', ' ', $p->getString('subject')));
            $template->html = $this->sanitizer->html($p->getString('html'));
            if ('' === trim(strip_tags($template->html, '<img>'))) {
                $template->html = '';
            }
            $template->updatedAt = new \DateTimeImmutable();
            foreach ($this->validator->validate($template) as $violation) {
                $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
            }
            if (null === $template->id && \count($this->templates->forOwner($user->getAddress())) >= ReplyTemplate::LIMIT) {
                $errors['name'] = 'You have reached the number of templates you can keep.';
            }
            if ([] === $errors) {
                $this->templates->save($template);
                $this->addFlash('saved', null === $id ? 'Template created' : 'Template saved');

                return $this->redirectToRoute('app_settings_templates', status: Response::HTTP_SEE_OTHER);
            }
        }

        return $this->page(['templates' => $this->templates->forOwner($user->getAddress()), 'template' => $template, 'errors' => $errors], [] === $errors ? 200 : 422);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function page(array $context, int $status = 200): Response
    {
        return $this->render('settings/templates.html.twig', $context + [
            'section' => 'templates',
            'folders' => $this->reader->folders(),
            'current' => null,
            'view' => 'settings',
        ], new Response(status: $status));
    }
}
