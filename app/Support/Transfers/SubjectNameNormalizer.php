<?php

namespace App\Support\Transfers;

use Illuminate\Support\Str;

class SubjectNameNormalizer
{
    /**
     * Normalize a subject name for extraction and comparison.
     */
    public function normalize(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        $value = preg_replace('/\s*\/\s*.*/u', '', $value) ?? $value;
        $value = str_replace(['`', '’', 'ʻ', 'ʼ', '‘'], "'", $value);
        $value = mb_strtolower($value);
        $value = $this->normalizeRomanNumerals($value);
        $value = preg_replace("/[^[:alnum:]' ]+/u", ' ', $value) ?? $value;
        $value = preg_replace("/'+/u", "'", $value) ?? $value;

        return Str::squish($value);
    }

    /**
     * Convert standalone roman numerals to Arabic digits.
     */
    private function normalizeRomanNumerals(string $value): string
    {
        return preg_replace_callback('/\b[ivx]+\b/u', function (array $matches): string {
            $roman = strtoupper($matches[0]);

            return match ($roman) {
                'I' => '1',
                'II' => '2',
                'III' => '3',
                'IV' => '4',
                'V' => '5',
                'VI' => '6',
                'VII' => '7',
                'VIII' => '8',
                'IX' => '9',
                'X' => '10',
                default => $matches[0],
            };
        }, $value) ?? $value;
    }
}
