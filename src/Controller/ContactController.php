<?php

declare(strict_types=1);

namespace App\Controller;

use App\Contacts\Suggestions;
use App\Entity\Contact;
use App\Http\Input;
use App\Imap\Exception\ImapException;
use App\Mail\Exception\MailServerUnavailable;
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
        $group = $request->query->getString('group');
        $all = $this->contacts->forOwner($this->owner(), $search);
        $groups = self::groupsOf($all);
        if ('' !== $group) {
            $all = array_values(array_filter($all, static fn (Contact $c): bool => \in_array($group, $c->groups, true)));
        }
        $selected = null;
        if (Input::int($request->query, 'id') > 0) {
            $selected = $this->own(Input::int($request->query, 'id'));
        } elseif ($request->query->getBoolean('new')) {
            $selected = new Contact($this->owner());
            $selected->address = mb_substr($request->query->getString('address'), 0, 254);
            $selected->name = mb_substr($request->query->getString('name'), 0, 120);
        }

        return $this->page($all, $selected, $search, groups: $groups, group: $group);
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
        $contact->groups = Contact::groupsFrom($p->getString('groups'));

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

    /** What one exchanged lately with a contact, loaded once the card is shown. */
    #[Route('/{id}/messages', name: 'app_contacts_messages', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function messages(int $id): Response
    {
        $contact = $this->own($id);
        try {
            $messages = $this->reader->latestWith($contact->address);
        } catch (ImapException|MailServerUnavailable) {
            $messages = null;
        }

        return $this->render('contacts/_messages.html.twig', ['contact' => $contact, 'messages' => $messages]);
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
     * @param array<string, int>    $groups
     */
    private function page(array $all, ?Contact $selected, string $search, array $errors = [], int $status = 200, ?array $groups = null, string $group = ''): Response
    {
        return $this->render('contacts/index.html.twig', [
            'contacts' => $all,
            'selected' => $selected,
            'search' => $search,
            'errors' => $errors,
            'groups' => $groups ?? self::groupsOf($this->contacts->forOwner($this->owner())),
            'group' => $group,
            'folders' => $this->reader->folders(),
            'current' => null,
            'view' => 'contacts',
        ], new Response(status: $status));
    }

    /**
     * @param list<Contact> $contacts
     *
     * @return array<string, int> group => members
     */
    private static function groupsOf(array $contacts): array
    {
        $groups = [];
        foreach ($contacts as $contact) {
            foreach ($contact->groups as $name) {
                $groups[$name] = ($groups[$name] ?? 0) + 1;
            }
        }
        uksort($groups, strnatcasecmp(...));

        return $groups;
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
