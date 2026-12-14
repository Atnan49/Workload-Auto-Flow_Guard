<?php

namespace App\Enums;

enum Department: string
{
    case IT = 'IT';
    case CS = 'CS';
    case OPERATIONS = 'Operations';
    case FINANCE = 'Finance';
    case CREATIVE = 'Creative';

    /**
     * @return list<string>
     */
    public static function presets(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Normalize a category/department string while preserving existing workspace casing and standard presets.
     *
     * @param  iterable<int, string>  $existing
     */
    public static function normalize(string|self $value, iterable $existing = []): string
    {
        if ($value instanceof self) {
            return $value->value;
        }

        $clean = trim((string) preg_replace('/\s+/u', ' ', $value));
        if ($clean === '') {
            return self::OPERATIONS->value;
        }

        $lower = mb_strtolower($clean);

        foreach ($existing as $candidate) {
            $candidateClean = trim((string) $candidate);
            if ($candidateClean !== '' && mb_strtolower($candidateClean) === $lower) {
                return $candidateClean;
            }
        }

        foreach (self::cases() as $preset) {
            if (mb_strtolower($preset->value) === $lower) {
                return $preset->value;
            }
        }

        return mb_substr($clean, 0, 24);
    }
}