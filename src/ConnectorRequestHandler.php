<?php

declare(strict_types=1);

namespace App;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ConnectorRequestHandler
{
    /**
     * @var callable
     */
    private $connectorFactory;

    public function __construct(
        private LoggerInterface $logger,
        ?callable $connectorFactory = null
    ) {
        $this->connectorFactory = $connectorFactory
            ?? static fn(
                array $connection,
                string $type,
                LoggerInterface $logger
            ): ConnectorEndpointInterface => new BiConnector($connection, $type, $logger);
    }

    public function handle(Request $request): Response
    {
        $action = (string)$request->query->get('action', '');
        $connectionType = (string)$request->query->get('connection_type', '');

        try {
            $input = $this->extractInput($request);

            $this->logger->debug('index.init', [
                'request' => $request->request->all(),
                'query' => $request->query->all(),
                'input' => $input,
                'action' => $action,
                'connectionType' => $connectionType,
                'contentType' => (string)$request->headers->get('Content-Type', ''),
                'method' => $request->getMethod(),
                'uri' => $request->getRequestUri()
            ]);

            if (
                $this->requiresConnection($action)
                && (empty($input['connection']) || !is_array($input['connection']))
            ) {
                throw new \InvalidArgumentException('Connection parameters are required for action: ' . $action);
            }

            if ($this->requiresConnection($action) && !in_array($connectionType, ['mysql', 'postgresql'], true)) {
                throw new \InvalidArgumentException(
                    'Valid connection_type (mysql or postgresql) is required for action: ' . $action
                );
            }

            $connector = ($this->connectorFactory)($input['connection'] ?? [], $connectionType, $this->logger);
            $response = $this->dispatchAction($connector, $action, $input);
        } catch (\InvalidArgumentException $exception) {
            $this->logger->warning('index.validationError', [
                'action' => $action,
                'message' => $exception->getMessage()
            ]);

            $response = new Response(
                json_encode(['error' => $exception->getMessage()]) ?: '{"error":"Validation error"}',
                400,
                ['Content-Type' => 'application/json']
            );
        } catch (\Throwable $exception) {
            $this->logger->error('index.error', [
                'action' => $action,
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString()
            ]);

            $response = new Response(
                json_encode(['error' => $exception->getMessage()]) ?: '{"error":"Unknown error"}',
                500,
                ['Content-Type' => 'application/json']
            );
        }

        $this->logger->debug('index.response', [
            'statusCode' => $response->getStatusCode(),
            'contentType' => $response->headers->get('Content-Type')
        ]);

        return $response;
    }

    private function extractInput(Request $request): array
    {
        $input = $request->request->all() ?: [];
        $contentType = (string)$request->headers->get('Content-Type', '');
        $rawContent = trim((string)$request->getContent());

        if ($rawContent === '') {
            return $input;
        }

        $decodedInput = json_decode($rawContent, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decodedInput)) {
            return array_replace_recursive($input, $decodedInput);
        }

        if (str_contains($contentType, 'application/json')) {
            throw new \InvalidArgumentException('Invalid JSON request body');
        }

        return $input;
    }

    private function requiresConnection(string $action): bool
    {
        return in_array($action, ['check', 'table_list', 'table_description', 'data'], true);
    }

    private function dispatchAction(ConnectorEndpointInterface $connector, string $action, array $input): Response
    {
        return match ($action) {
            'check' => $this->handleCheck($connector),
            'table_list' => $this->handleTableList($connector, $input),
            'table_description' => $this->handleTableDescription($connector, $input),
            'data' => $this->handleData($connector, $input),
            default => new Response(
                json_encode(['error' => 'Unknown action: ' . $action]) ?: '{"error":"Unknown action"}',
                400,
                ['Content-Type' => 'application/json']
            ),
        };
    }

    private function handleCheck(ConnectorEndpointInterface $connector): Response
    {
        $this->logger->info('BiConnector.check.start');

        return $connector->check();
    }

    private function handleTableList(ConnectorEndpointInterface $connector, array $input): Response
    {
        $this->logger->info('BiConnector.tableList.start', [
            'searchString' => $input['searchString'] ?? ''
        ]);

        return $connector->tableList((string)($input['searchString'] ?? ''));
    }

    private function handleTableDescription(ConnectorEndpointInterface $connector, array $input): Response
    {
        $this->logger->info('BiConnector.tableDescription.start', [
            'table' => $input['table'] ?? ''
        ]);

        return $connector->tableDescription((string)($input['table'] ?? ''));
    }

    private function handleData(ConnectorEndpointInterface $connector, array $input): Response
    {
        $this->logger->info('BiConnector.getData.start', [
            'table' => $input['table'] ?? '',
            'select' => $input['select'] ?? [],
            'filter' => $input['filter'] ?? [],
            'limit' => $this->normalizeLimit($input['limit'] ?? 100)
        ]);

        return $connector->getData(
            (string)($input['table'] ?? ''),
            is_array($input['select'] ?? null) ? $input['select'] : [],
            is_array($input['filter'] ?? null) ? $input['filter'] : [],
            $this->normalizeLimit($input['limit'] ?? 100)
        );
    }

    private function normalizeLimit(mixed $limit): int
    {
        $normalizedLimit = (int)$limit;

        return $normalizedLimit > 0 ? $normalizedLimit : 100;
    }
}
