<?php

declare(strict_types=1);

namespace App;

use Transliterator;

class FieldNameMapper
{
    /**
     * @param array<int, array{originalName: string, type: string}> $fieldDefinitions
     *
     * @return array<string, array{code: string, name: string, originalName: string, type: string}>
     */
    public function buildMappings(array $fieldDefinitions): array
    {
        $mappings = [];
        $usedCodes = [];

        foreach ($fieldDefinitions as $fieldDefinition) {
            $baseCode = $this->normalizeFieldCode($fieldDefinition['originalName']);
            $code = $this->makeUniqueCode($baseCode, $usedCodes);
            $usedCodes[] = $code;

            $mappings[$code] = [
                'code' => $code,
                'name' => $code,
                'originalName' => $fieldDefinition['originalName'],
                'type' => $fieldDefinition['type'],
            ];
        }

        return $mappings;
    }

    public function normalizeFieldCode(string $fieldName): string
    {
        $normalizedFieldName = trim($fieldName);
        $normalizedFieldName = $this->transliterateToAscii($normalizedFieldName);
        $normalizedFieldName = strtoupper($normalizedFieldName);
        $normalizedFieldName = (string)preg_replace('/[^A-Z0-9]+/', '_', $normalizedFieldName);
        $normalizedFieldName = trim($normalizedFieldName, '_');
        $normalizedFieldName = (string)preg_replace('/_+/', '_', $normalizedFieldName);

        if ($normalizedFieldName === '') {
            $normalizedFieldName = 'FIELD';
        }

        if (preg_match('/^[0-9]/', $normalizedFieldName) === 1) {
            $normalizedFieldName = 'FIELD_' . $normalizedFieldName;
        }

        return $normalizedFieldName;
    }

    /**
     * @param array<int, string> $usedCodes
     */
    private function makeUniqueCode(string $baseCode, array $usedCodes): string
    {
        if (!in_array($baseCode, $usedCodes, true)) {
            return $baseCode;
        }

        $suffix = 2;

        do {
            $candidate = $baseCode . '_' . $suffix;
            $suffix++;
        } while (in_array($candidate, $usedCodes, true));

        return $candidate;
    }

    private function transliterateToAscii(string $value): string
    {
        if (class_exists(Transliterator::class)) {
            $transliterator = Transliterator::create('Any-Latin; Latin-ASCII');

            if ($transliterator instanceof Transliterator) {
                $transliterated = $transliterator->transliterate($value);

                if (is_string($transliterated) && $transliterated !== '') {
                    return $transliterated;
                }
            }
        }

        return $value;
    }
}
