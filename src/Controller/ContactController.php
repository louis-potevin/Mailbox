<?php

declare(strict_types=1);

namespace App\Controller;

use App\Contacts\Suggestions;
use App\Entity\Contact;
use App\Http\Input;
use App\Mail\MailboxReader;
use App\Repository\ContactRepository;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/contacts')]
final class ContactController extends AbstractController
{
    public function __construct(
        private readonly ContactRepository $contacts,
        private readonly MailboxReader $reader,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'app_contacts', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = $request->query->getString('q');
        $all = $this->contacts->forOwner($this->owner(), $search);
        $selected = null;
        if (Input::int($request->query, 'id') > 0) {
            $selected = $this->own(Input::int($request->query, 'id'));
        } elseif ($request->query->getBoolean('new')) {
            $selected = new Contact($this->owner());
            $selected->address = mb_substr($request->query->getString('address'), 0, 254);
            $selected->name = mb_substr($request->query->getString('name'), 0, 120);
        }

        return $this->page($all, $selected, $search);
    }

    #[Route('', name: 'app_contacts_save', methods: ['POST'])]
    public function save(Request $request): Response
    {
        $this->checkToken($request);
        $p = $request->getPayload();
        $id = Input::int($p, 'id');
        $contact = $id > 0 ? $this->own($id) : new Contact($this->owner());
        $contact->address = mb_strtolower(trim($p->getString('address')));
        $contact->name = trim($p->getString('name'));
        $contact->organization = trim($p->getString('organization'));
        $contact->phone = trim($p->getString('phone'));
        $contact->notes = trim($p->getString('notes'));
        $contact->favorite = $p->getBoolean('favorite');

        $errors = $this->validator->validate($contact);
        $duplicate = $this->contacts->findOneBy(['owner' => $contact->owner, 'address' => $contact->address]);
        if (0 === \count($errors) && (null === $duplicate || $duplicate->id === $contact->id)) {
            $this->contacts->save($contact);
            $this->addFlash('saved', 'Contact saved');

            return $this->redirectToRoute('app_contacts', ['id' => $contact->id], Response::HTTP_SEE_OTHER);
        }
        $messages = [];
        foreach ($errors as $error) {
            $messages[$error->getPropertyPath()] = (string) $error->getMessage();
        }
        if (null !== $duplicate && $duplicate->id !== $contact->id) {
            $messages['address'] = 'You already have a contact with this address.';
        }

        return $this->page($this->contacts->forOwner($this->owner()), $contact, '', $messages, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    #[Route('/{id}/delete', name: 'app_contacts_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request): RedirectResponse
    {
        $this->checkToken($request);
        $this->contacts->remove($this->own($id));
        $this->addFlash('done', 'Contact deleted');

        return $this->redirectToRoute('app_contacts', status: Response::HTTP_SEE_OTHER);
    }

    /**
     * Address autocompletion for the compose form.
     */
    #[Route('/suggest', name: 'app_contacts_suggest', methods: ['GET'])]
    public function suggest(Request $request, Suggestions $suggestions): JsonResponse
    {
        return new JsonResponse($suggestions->find($this->owner(), mb_substr($request->query->getString('q'), 0, 100)), headers: ['Cache-Control' => 'private, no-store']);
    }

    /**
     * @param list<Contact>         $all
     * @param array<string, string> $errors
     */
    private function page(array $all, ?Contact $selected, string $search, array $errors = [], int $status = 200): Response
    {
        return $this->render('contacts/index.html.twig', [
            'contacts' => $all,
            'selected' => $selected,
            'search' => $search,
            'errors' => $errors,
            'folders' => $this->reader->folders(),
            'current' => null,
            'view' => 'contacts',
        ], new Response(status: $status));
    }

    private function own(int $id): Contact
    {
        $contact = $this->contacts->find($id);
        if (null === $contact || $contact->owner !== mb_strtolower($this->owner())) {
            throw new NotFoundHttpException();
        }

        return $contact;
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('contacts', $request->getPayload()->getString('_token'))) {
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
