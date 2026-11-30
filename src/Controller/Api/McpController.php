<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiUser;
use App\Api\PublicUrl;
use App\Mcp\McpServer;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/** The Streamable HTTP endpoint of the MCP server. */
#[AsController]
final readonly class McpController
{
    #[Route('/mcp', name: 'mcp', methods: ['POST'])]
    public function __invoke(Request $request, McpServer $server, PublicUrl $url): Response
    {
        $origin = $request->headers->get('Origin');
        // Against DNS rebinding: pages of other sites have no business here.
        if (null !== $origin && $origin !== $url->base()) {
            return new JsonResponse(['jsonrpc' => '2.0', 'error' => ['code' => -32600, 'message' => 'Origin not allowed.']], 403);
        }
        if ('json' !== $request->getContentTypeFormat()) {
            return new JsonResponse(['jsonrpc' => '2.0', 'error' => ['code' => -32700, 'message' => 'Send JSON.']], 415);
        }
        $message = json_decode($request->getContent(), true, 64);
        if (!\is_array($message) || array_is_list($message)) {
            return new JsonResponse(['jsonrpc' => '2.0', 'error' => ['code' => -32700, 'message' => 'One JSON-RPC message is expected.']], 400);
        }
        [$status, $response] = $server->handle(
            $message,
            $request->headers->get('MCP-Protocol-Version'),
            $request->headers->get('Mcp-Method'),
            $request->headers->get('Mcp-Name'),
            ApiUser::of($request) ?? throw new \LogicException('Not signed in.'),
        );

        return null === $response ? new Response(status: $status) : new JsonResponse($response, $status);
    }
}
