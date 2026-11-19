<?php

namespace App\Api\GraphQL\Controller;

use App\Api\GraphQL\Schema\ChowzterSchema;
use GraphQL\GraphQL;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\AsController;
use GraphQL\Error\DebugFlag;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;


#[AsController]
final class GraphQLController
{
    public function __construct(
        private readonly ChowzterSchema $chowzterSchema,
        private readonly ParameterBagInterface $params,
    ) {
    }

    #[Route('/graphql', name: 'chowzter_graphql', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $payload = json_decode(
                $request->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            return new JsonResponse([
                'errors' => [
                    ['message' => 'Invalid JSON request body.'],
                ],
            ], 400);
        }

        if (
            !is_array($payload)
            || !isset($payload['query'])
            || !is_string($payload['query'])
        ) {
            return new JsonResponse([
                'errors' => [
                    ['message' => 'A GraphQL query string is required.'],
                ],
            ], 400);
        }

        $variables = $payload['variables'] ?? null;

        if ($variables !== null && !is_array($variables)) {
            return new JsonResponse([
                'errors' => [
                    ['message' => 'Variables must be a JSON object.'],
                ],
            ], 400);
        }

        $result = GraphQL::executeQuery(
            $this->chowzterSchema->build(),
            $payload['query'],
            null,
            null,
            $variables,
            isset($payload['operationName'])
                && is_string($payload['operationName'])
                    ? $payload['operationName']
                    : null,
        );

        // Inside your existing controller method: uncomment this to get error
        $debugFlags = $this->params->get('kernel.debug')
            ? DebugFlag::INCLUDE_DEBUG_MESSAGE | DebugFlag::INCLUDE_TRACE
            : DebugFlag::NONE;

        return new JsonResponse($result->toArray($debugFlags));

        return new JsonResponse($result->toArray());
    }
}
