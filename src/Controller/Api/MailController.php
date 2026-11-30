<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiProblem;
use App\Api\ApiUser;
use App\Api\MailApi;
use App\Api\RequiresScope;
use App\Api\Scope;
use App\Http\Idempotency;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * REST API: account, folders, messages, sending, labels. Documented in
 * App\Api\OpenApi, which a test compares to these routes.
 */
#[AsController]
#[Route('/api/v1', format: 'json')]
final readonly class MailController
{
    public function __construct(private MailApi $api)
    {
    }

    #[Route('/me', name: 'api_me', methods: ['GET'])]
    public function me(Request $request): JsonResponse
    {
        return new JsonResponse($this->api->account(self::user($request)));
    }

    // ---- Folders

    #[Route('/folders', name: 'api_folders', methods: ['GET'])]
    #[RequiresScope(Scope::MailRead)]
    public function folders(): JsonResponse
    {
        return new JsonResponse(['data' => $this->api->folders()]);
    }

    #[Route('/folders', name: 'api_folder_create', methods: ['POST'])]
    #[RequiresScope(Scope::MailModify)]
    public function createFolder(Request $request): JsonResponse
    {
        $body = JsonBody::of($request, ['name', 'parent_id']);

        return new JsonResponse($this->api->createFolder(JsonBody::string($body, 'name'), JsonBody::string($body, 'parent_id', false) ?: null), 201);
    }

    #[Route('/folders/{id}', name: 'api_folder_rename', methods: ['PATCH'])]
    #[RequiresScope(Scope::MailModify)]
    public function renameFolder(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->api->renameFolder($id, JsonBody::string(JsonBody::of($request, ['name']), 'name')));
    }

    #[Route('/folders/{id}', name: 'api_folder_delete', methods: ['DELETE'])]
    #[RequiresScope(Scope::MailDelete)]
    public function deleteFolder(string $id): Response
    {
        $this->api->deleteFolder($id);

        return new Response(status: 204);
    }

    #[Route('/folders/{id}/empty', name: 'api_folder_empty', methods: ['POST'])]
    #[RequiresScope(Scope::MailDelete)]
    public function emptyFolder(string $id): JsonResponse
    {
        return new JsonResponse(['deleted' => $this->api->emptyFolder($id)]);
    }

    #[Route('/folders/{id}/senders', name: 'api_folder_senders', methods: ['GET'])]
    #[RequiresScope(Scope::MailRead)]
    public function senders(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->api->senders($id, $request->query->getInt('limit', 50)));
    }

    // ---- Messages

    #[Route('/messages', name: 'api_messages', methods: ['GET'])]
    #[RequiresScope(Scope::MailRead)]
    public function messages(Request $request): JsonResponse
    {
        $q = $request->query;
        $page = $this->api->search($q->getString('folder', 'inbox'), $q->getString('q'), $q->getInt('limit', 25), $q->getString('cursor') ?: null);
        $response = new JsonResponse(['data' => $page['data'], 'total' => $page['total'], 'next_cursor' => $page['next']]);
        if (null !== $page['next']) {
            $response->headers->set('Link', \sprintf('<%s?%s>; rel="next"', $request->getSchemeAndHttpHost().$request->getPathInfo(), http_build_query(['cursor' => $page['next']] + $q->all())));
        }

        return $response;
    }

    #[Route('/messages', name: 'api_message_send', methods: ['POST'])]
    #[RequiresScope(Scope::MailSend)]
    public function send(Request $request, Idempotency $idempotency): JsonResponse
    {
        $body = JsonBody::of($request, MailApi::MESSAGE_FIELDS);

        return $idempotency->once($request, self::user($request)->token->owner, fn (): JsonResponse => new JsonResponse($this->api->write($body, true, self::user($request)), 201));
    }

    #[Route('/drafts', name: 'api_draft_create', methods: ['POST'])]
    #[RequiresScope(Scope::MailModify)]
    public function draft(Request $request): JsonResponse
    {
        return new JsonResponse($this->api->write(JsonBody::of($request, MailApi::MESSAGE_FIELDS), false, self::user($request)), 201);
    }

    #[Route('/messages/actions', name: 'api_messages_act', methods: ['POST'])]
    #[RequiresScope(Scope::MailModify)]
    public function act(Request $request): JsonResponse
    {
        $body = JsonBody::of($request, ['ids', 'q', 'folder', 'action', 'target', 'dry_run']);
        $dryRun = JsonBody::bool($body, 'dry_run');
        $ids = $body['ids'] ?? null;
        $target = isset($body['target']) && \is_scalar($body['target']) ? (string) $body['target'] : null;
        if (\is_array($ids)) {
            if ($dryRun) {
                return new JsonResponse(['matched' => \count($ids), 'applied' => false]);
            }

            $ids = array_values(array_filter($ids, is_string(...)));
            $moved = $this->api->act($ids, JsonBody::string($body, 'action'), $target, self::user($request));

            return new JsonResponse(['matched' => \count($ids), 'applied' => true, 'new_ids' => (object) $moved]);
        }
        // Without identifiers: everything that matches a search.
        if (!\is_string($body['q'] ?? null)) {
            throw ApiProblem::invalid('Give "ids", or "q" (empty for the whole folder).');
        }

        return new JsonResponse($this->api->actOnAll(JsonBody::string($body, 'folder'), $body['q'], JsonBody::string($body, 'action'), $target, $dryRun, self::user($request)));
    }

    #[Route('/messages/{id}', name: 'api_message', methods: ['GET'])]
    #[RequiresScope(Scope::MailRead)]
    public function message(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->api->message($id, $request->query->getBoolean('html')));
    }

    #[Route('/messages/{id}', name: 'api_message_delete', methods: ['DELETE'])]
    #[RequiresScope(Scope::MailModify)]
    public function delete(string $id, Request $request): Response
    {
        $this->api->act([$id], $request->query->getBoolean('permanent') ? 'delete' : 'trash', null, self::user($request));

        return new Response(status: 204);
    }

    #[Route('/messages/{id}/raw', name: 'api_message_raw', methods: ['GET'])]
    #[RequiresScope(Scope::MailRead)]
    public function raw(string $id): Response
    {
        return new Response($this->api->raw($id), 200, ['Content-Type' => 'message/rfc822', 'Content-Disposition' => 'attachment; filename="message.eml"', 'X-Content-Type-Options' => 'nosniff']);
    }

    #[Route('/messages/{id}/attachments/{index}', name: 'api_attachment', requirements: ['index' => '\d+'], methods: ['GET'])]
    #[RequiresScope(Scope::MailRead)]
    public function attachment(string $id, int $index): Response
    {
        $file = $this->api->attachment($id, $index);

        return new Response($file['content'], 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', str_replace(['/', '\\', '%'], '_', $file['filename']), 'attachment'),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // ---- Labels

    #[Route('/labels', name: 'api_labels', methods: ['GET'])]
    #[RequiresScope(Scope::MailRead)]
    public function labels(): JsonResponse
    {
        return new JsonResponse(['data' => $this->api->labels()]);
    }

    #[Route('/labels', name: 'api_label_create', methods: ['POST'])]
    #[RequiresScope(Scope::MailModify)]
    public function createLabel(Request $request): JsonResponse
    {
        return new JsonResponse($this->api->createLabel(JsonBody::string(JsonBody::of($request, ['name']), 'name')), 201);
    }

    #[Route('/labels/{id}', name: 'api_label_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[RequiresScope(Scope::MailModify)]
    public function deleteLabel(int $id): Response
    {
        $this->api->deleteLabel($id);

        return new Response(status: 204);
    }

    // ---- Contacts

    #[Route('/contacts', name: 'api_contacts', methods: ['GET'])]
    #[RequiresScope(Scope::ContactsRead)]
    public function contacts(Request $request): JsonResponse
    {
        return new JsonResponse(['data' => $this->api->contacts($request->query->getString('q'))]);
    }

    #[Route('/contacts', name: 'api_contact_create', methods: ['POST'])]
    #[RequiresScope(Scope::ContactsWrite)]
    public function createContact(Request $request): JsonResponse
    {
        return new JsonResponse($this->api->saveContact(null, JsonBody::of($request, MailApi::CONTACT_FIELDS)), 201);
    }

    #[Route('/contacts/{id}', name: 'api_contact', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresScope(Scope::ContactsRead)]
    public function contact(int $id): JsonResponse
    {
        return new JsonResponse($this->api->contactById($id));
    }

    #[Route('/contacts/{id}', name: 'api_contact_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[RequiresScope(Scope::ContactsWrite)]
    public function updateContact(int $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->api->saveContact($id, JsonBody::of($request, MailApi::CONTACT_FIELDS)));
    }

    #[Route('/contacts/{id}', name: 'api_contact_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[RequiresScope(Scope::ContactsWrite)]
    public function deleteContact(int $id): Response
    {
        $this->api->deleteContact($id);

        return new Response(status: 204);
    }

    private static function user(Request $request): ApiUser
    {
        return ApiUser::of($request) ?? throw new \LogicException('Not signed in.');
    }
}
