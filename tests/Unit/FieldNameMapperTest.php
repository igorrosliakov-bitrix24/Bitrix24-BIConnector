<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\FieldNameMapper;
use PHPUnit\Framework\TestCase;

class FieldNameMapperTest extends TestCase
{
    public function testNormalizeFieldCodeConvertsFriendlyNamesToBitrixFormat(): void
    {
        $mapper = new FieldNameMapper();

        $this->assertSame('CREATED_BY', $mapper->normalizeFieldCode('Created By'));
        $this->assertSame('OPENED_AT', $mapper->normalizeFieldCode('opened_at'));
        $this->assertSame('CITY_REGION', $mapper->normalizeFieldCode('City / Region'));
        $this->assertSame('FIELD_2024_TOTAL', $mapper->normalizeFieldCode('2024 total'));
    }

    public function testBuildMappingsMakesCollidingCodesUnique(): void
    {
        $mapper = new FieldNameMapper();

        $mappings = $mapper->buildMappings([
            ['originalName' => 'Created By', 'type' => 'string'],
            ['originalName' => 'Created-By', 'type' => 'string'],
            ['originalName' => 'Created_By', 'type' => 'string'],
        ]);

        $this->assertArrayHasKey('CREATED_BY', $mappings);
        $this->assertArrayHasKey('CREATED_BY_2', $mappings);
        $this->assertArrayHasKey('CREATED_BY_3', $mappings);
        $this->assertSame('Created By', $mappings['CREATED_BY']['originalName']);
        $this->assertSame('Created-By', $mappings['CREATED_BY_2']['originalName']);
        $this->assertSame('Created_By', $mappings['CREATED_BY_3']['originalName']);
    }
}
