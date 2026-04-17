<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ConnectorEndpointInterface;
use App\ConnectorRequestHandler;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ConnectorRequestHandlerTest extends TestCase
{
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testHandleReturnsBadRequestForInvalidJsonBody(): void
    {
        $handler = new ConnectorRequestHandler($this->logger);
        $request = Request::create(
            '/?action=check&connection_type=mysql',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{"connection":'
        );

        $response = $handler->handle($request);
        $responseData = json_decode((string)$response->getContent(), true);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('Invalid JSON request body', $responseData['error']);
    }

    public function testHandleReturnsBadRequestWhenConnectionIsMissing(): void
    {
        $handler = new ConnectorRequestHandler($this->logger);
        $request = Request::create('/?action=check&connection_type=mysql', 'POST');

        $response = $handler->handle($request);
        $responseData = json_decode((string)$response->getContent(), true);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('Connection parameters are required for action: check', $responseData['error']);
    }

    public function testHandleReturnsBadRequestForInvalidConnectionType(): void
    {
        $handler = new ConnectorRequestHandler($this->logger);
        $request = Request::create(
            '/?action=check&connection_type=sqlite',
            'POST',
            ['connection' => ['host' => 'localhost']]
        );

        $response = $handler->handle($request);
        $responseData = json_decode((string)$response->getContent(), true);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame(
            'Valid connection_type (mysql or postgresql) is required for action: check',
            $responseData['error']
        );
    }

    public function testHandleReturnsBadRequestForUnknownAction(): void
    {
        $handler = new ConnectorRequestHandler($this->logger);
        $request = Request::create('/?action=unknown', 'GET');

        $response = $handler->handle($request);
        $responseData = json_decode((string)$response->getContent(), true);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('Unknown action: unknown', $responseData['error']);
    }

    public function testHandleParsesJsonAndPassesConnectionToConnectorFactory(): void
    {
        $capturedArguments = [];
        $connector = new class () implements ConnectorEndpointInterface {
            public function check(): Response
            {
                return new Response(
                    json_encode(['status' => 'OK']) ?: '{}',
                    200,
                    ['Content-Type' => 'application/json']
                );
            }

            public function tableList(string $searchString = ''): Response
            {
                return new Response('[]', 200, ['Content-Type' => 'application/json']);
            }

            public function tableDescription(string $tableName): Response
            {
                return new Response('[]', 200, ['Content-Type' => 'application/json']);
            }

            public function getData(string $tableName, array $select, array $filter, int $limit): Response
            {
                return new Response('[]', 200, ['Content-Type' => 'application/json']);
            }
        };

        $handler = new ConnectorRequestHandler(
            $this->logger,
            static function (array $connection, string $type, LoggerInterface $logger) use (
                &$capturedArguments,
                $connector
            ): ConnectorEndpointInterface {
                $capturedArguments = [
                    'connection' => $connection,
                    'type' => $type,
                    'logger' => $logger
                ];

                return $connector;
            }
        );

        $request = Request::create(
            '/?action=check&connection_type=postgresql',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'connection' => [
                    'host' => 'postgres-test',
                    'password' => 'test_pass'
                ]
            ]) ?: '{}'
        );

        $response = $handler->handle($request);
        $responseData = json_decode((string)$response->getContent(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('OK', $responseData['status']);
        $this->assertSame('postgres-test', $capturedArguments['connection']['host']);
        $this->assertSame('test_pass', $capturedArguments['connection']['password']);
        $this->assertSame('postgresql', $capturedArguments['type']);
        $this->assertSame($this->logger, $capturedArguments['logger']);
    }

    public function testHandleNormalizesZeroLimitToDefaultValue(): void
    {
        $capturedArguments = [];
        $connector = new class ($capturedArguments) implements ConnectorEndpointInterface {
            private array $capturedArguments;

            public function __construct(array &$capturedArguments)
            {
                $this->capturedArguments = &$capturedArguments;
            }

            public function check(): Response
            {
                return new Response('[]', 200, ['Content-Type' => 'application/json']);
            }

            public function tableList(string $searchString = ''): Response
            {
                return new Response('[]', 200, ['Content-Type' => 'application/json']);
            }

            public function tableDescription(string $tableName): Response
            {
                return new Response('[]', 200, ['Content-Type' => 'application/json']);
            }

            public function getData(string $table, array $select, array $filter, int $limit): Response
            {
                $this->capturedArguments = [
                    'table' => $table,
                    'select' => $select,
                    'filter' => $filter,
                    'limit' => $limit
                ];

                return new Response('[]', 200, ['Content-Type' => 'application/json']);
            }
        };

        $handler = new ConnectorRequestHandler(
            $this->logger,
            static fn(): ConnectorEndpointInterface => $connector
        );

        $request = Request::create(
            '/?action=data&connection_type=mysql',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'table' => 'users',
                'select' => ['ID'],
                'filter' => ['ID' => 1],
                'limit' => 0,
                'connection' => ['host' => 'mysql-test']
            ]) ?: '{}'
        );

        $response = $handler->handle($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('users', $capturedArguments['table']);
        $this->assertSame(100, $capturedArguments['limit']);
    }
}
