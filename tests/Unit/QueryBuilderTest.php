<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\QueryBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class QueryBuilderTest extends TestCase
{
    private Connection $connection;
    private LoggerInterface $logger;
    private QueryBuilder $queryBuilder;

    protected function setUp(): void
    {
        $this->connection = $this->createMock(Connection::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->queryBuilder = new QueryBuilder($this->connection, $this->logger);
    }

    public function testConstructor(): void
    {
        $this->assertInstanceOf(QueryBuilder::class, $this->queryBuilder);
    }

    public function testFormatDataForBitrix(): void
    {
        $reflection = new \ReflectionClass($this->queryBuilder);
        $method = $reflection->getMethod('formatDataForBitrix');
        $method->setAccessible(true);

        // Test empty data
        $result = $method->invoke($this->queryBuilder, [], []);
        $this->assertEquals([], $result);

        // Test with data
        $rows = [
            ['id' => 1, 'name' => 'John', 'age' => 30],
            ['id' => 2, 'name' => 'Jane', 'age' => 25]
        ];
        $select = ['id', 'name'];

        $result = $method->invoke($this->queryBuilder, $rows, $select);

        // Should return header row + data rows
        $this->assertCount(3, $result);
        $this->assertEquals(['id', 'name'], $result[0]); // Header
        $this->assertEquals([1, 'John'], $result[1]); // First row
        $this->assertEquals([2, 'Jane'], $result[2]); // Second row
    }

    public function testFormatDataForBitrixWithAllFields(): void
    {
        $reflection = new \ReflectionClass($this->queryBuilder);
        $method = $reflection->getMethod('formatDataForBitrix');
        $method->setAccessible(true);

        $rows = [
            ['id' => 1, 'name' => 'John', 'age' => 30]
        ];
        $select = []; // Empty select means all fields

        $result = $method->invoke($this->queryBuilder, $rows, $select);

        $this->assertCount(2, $result);
        $this->assertEquals(['id', 'name', 'age'], $result[0]); // Header with all fields
        $this->assertEquals([1, 'John', 30], $result[1]); // Data row
    }

    public function testQuoteIdentifier(): void
    {
        $this->connection
            ->expects($this->once())
            ->method('quoteIdentifier')
            ->with('test_field')
            ->willReturn('`test_field`');

        $reflection = new \ReflectionClass($this->queryBuilder);
        $method = $reflection->getMethod('quoteIdentifier');
        $method->setAccessible(true);

        $result = $method->invoke($this->queryBuilder, 'test_field');
        $this->assertEquals('`test_field`', $result);
    }

    public function testBuildAndExecuteQueryWithEqualityFilterAndLimit(): void
    {
        $queryBuilder = $this->createSqliteQueryBuilder();

        $result = $queryBuilder->buildAndExecuteQuery(
            'users',
            ['ID', 'NAME'],
            ['CITY' => 'Tokyo'],
            1
        );

        $this->assertSame(['ID', 'NAME'], $result[0]);
        $this->assertCount(2, $result);
        $this->assertSame([1, 'Alice'], $result[1]);
    }

    public function testBuildAndExecuteQueryWithLikeFilter(): void
    {
        $queryBuilder = $this->createSqliteQueryBuilder();

        $result = $queryBuilder->buildAndExecuteQuery(
            'users',
            ['ID', 'NAME', 'CITY'],
            ['CITY' => ['operator' => 'LIKE', 'value' => 'on']],
            10
        );

        $this->assertSame(['ID', 'NAME', 'CITY'], $result[0]);
        $this->assertCount(2, $result);
        $this->assertSame([2, 'Bob', 'London'], $result[1]);
    }

    public function testBuildAndExecuteQueryWithArrayFilterUsesInCondition(): void
    {
        $queryBuilder = $this->createSqliteQueryBuilder();

        $result = $queryBuilder->buildAndExecuteQuery(
            'users',
            ['ID', 'CITY'],
            ['CITY' => ['Tokyo', 'Istanbul']],
            10
        );

        $this->assertSame(['ID', 'CITY'], $result[0]);
        $this->assertCount(3, $result);
        $this->assertSame([1, 'Tokyo'], $result[1]);
        $this->assertSame([3, 'Istanbul'], $result[2]);
    }

    public function testBuildAndExecuteQueryWithBetweenFilter(): void
    {
        $queryBuilder = $this->createSqliteQueryBuilder();

        $result = $queryBuilder->buildAndExecuteQuery(
            'users',
            ['ID', 'AGE'],
            ['AGE' => ['operator' => 'BETWEEN', 'from' => 30, 'to' => 35]],
            10
        );

        $this->assertSame(['ID', 'AGE'], $result[0]);
        $this->assertCount(3, $result);
        $this->assertSame([1, 30], $result[1]);
        $this->assertSame([2, 35], $result[2]);
    }

    public function testBuildAndExecuteQueryMapsBitrixFieldsBackToRealFieldNames(): void
    {
        $queryBuilder = $this->createSqliteQueryBuilderWithFriendlyFieldNames();
        $fieldMappings = [
            'CREATED_BY' => [
                'code' => 'CREATED_BY',
                'name' => 'CREATED_BY',
                'originalName' => 'Created By',
                'type' => 'string',
            ],
            'OFFICE_NAME' => [
                'code' => 'OFFICE_NAME',
                'name' => 'OFFICE_NAME',
                'originalName' => 'Office Name',
                'type' => 'string',
            ],
            'CITY_REGION' => [
                'code' => 'CITY_REGION',
                'name' => 'CITY_REGION',
                'originalName' => 'City / Region',
                'type' => 'string',
            ],
        ];

        $result = $queryBuilder->buildAndExecuteQuery(
            'friendly_columns',
            ['CREATED_BY', 'OFFICE_NAME'],
            ['CITY_REGION' => 'Tokyo / JP'],
            10,
            $fieldMappings
        );

        $this->assertSame(['CREATED_BY', 'OFFICE_NAME'], $result[0]);
        $this->assertCount(2, $result);
        $this->assertSame(['Alice Johnson', 'Marunouchi Hub'], $result[1]);
    }

    public function testBuildAndExecuteQueryReturnsNormalizedHeadersWhenSelectingAllMappedFields(): void
    {
        $queryBuilder = $this->createSqliteQueryBuilderWithFriendlyFieldNames();
        $fieldMappings = [
            'CREATED_BY' => [
                'code' => 'CREATED_BY',
                'name' => 'CREATED_BY',
                'originalName' => 'Created By',
                'type' => 'string',
            ],
            'OFFICE_NAME' => [
                'code' => 'OFFICE_NAME',
                'name' => 'OFFICE_NAME',
                'originalName' => 'Office Name',
                'type' => 'string',
            ],
            'CITY_REGION' => [
                'code' => 'CITY_REGION',
                'name' => 'CITY_REGION',
                'originalName' => 'City / Region',
                'type' => 'string',
            ],
        ];

        $result = $queryBuilder->buildAndExecuteQuery(
            'friendly_columns',
            [],
            [],
            10,
            $fieldMappings
        );

        $this->assertSame(['CREATED_BY', 'OFFICE_NAME', 'CITY_REGION'], $result[0]);
        $this->assertCount(3, $result);
        $this->assertSame(['Alice Johnson', 'Marunouchi Hub', 'Tokyo / JP'], $result[1]);
        $this->assertSame(['Bob Smith', 'Soho Corner', 'London / UK'], $result[2]);
    }

    private function createSqliteQueryBuilder(): QueryBuilder
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $connection->executeStatement(
            'CREATE TABLE users (
                ID INTEGER PRIMARY KEY,
                NAME TEXT NOT NULL,
                AGE INTEGER NOT NULL,
                CITY TEXT NOT NULL,
                CREATED_AT TEXT NOT NULL
            )'
        );

        $connection->insert('users', [
            'ID' => 1,
            'NAME' => 'Alice',
            'AGE' => 30,
            'CITY' => 'Tokyo',
            'CREATED_AT' => '2026-04-01 10:00:00',
        ]);
        $connection->insert('users', [
            'ID' => 2,
            'NAME' => 'Bob',
            'AGE' => 35,
            'CITY' => 'London',
            'CREATED_AT' => '2026-04-02 11:30:00',
        ]);
        $connection->insert('users', [
            'ID' => 3,
            'NAME' => 'Carol',
            'AGE' => 41,
            'CITY' => 'Istanbul',
            'CREATED_AT' => '2026-04-03 14:15:00',
        ]);

        return new QueryBuilder($connection, $this->createMock(LoggerInterface::class));
    }

    private function createSqliteQueryBuilderWithFriendlyFieldNames(): QueryBuilder
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $connection->executeStatement(
            'CREATE TABLE friendly_columns (
                "Created By" TEXT NOT NULL,
                "Office Name" TEXT NOT NULL,
                "City / Region" TEXT NOT NULL
            )'
        );

        $connection->executeStatement(
            'INSERT INTO friendly_columns ("Created By", "Office Name", "City / Region")
             VALUES (?, ?, ?)',
            ['Alice Johnson', 'Marunouchi Hub', 'Tokyo / JP']
        );
        $connection->executeStatement(
            'INSERT INTO friendly_columns ("Created By", "Office Name", "City / Region")
             VALUES (?, ?, ?)',
            ['Bob Smith', 'Soho Corner', 'London / UK']
        );

        return new QueryBuilder($connection, $this->createMock(LoggerInterface::class));
    }
}
