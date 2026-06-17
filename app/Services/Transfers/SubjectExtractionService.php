<?php

namespace App\Services\Transfers;

use App\Support\Transfers\SubjectNameNormalizer;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Smalot\PdfParser\Parser;

class SubjectExtractionService
{
    private const SUBJECT_ENTRY_PATTERN = '/^(?:\d{1,3}(?:\s+(?=[\p{L}(])|(?=[\p{L}(])))?(?<subject>[\p{L}(].+?)\s+(?:(?<load>\d+(?:[.,]\d+)?)\s*\/\s*)?(?<credit>\d+(?:[.,]\d+)?)\s+(?:(?<score>\d{1,3})\s*\/\s*)?(?<grade>\d{1,3}|[A-F](?:\+|-)?|[oO])\s*$/u';

    public function __construct(
        private readonly SubjectNameNormalizer $normalizer,
        private readonly Parser $parser = new Parser,
    ) {}

    /**
     * Extract raw text from the uploaded transcript PDF.
     */
    public function extractTextFromPdf(UploadedFile|string $pdf): string
    {
        $path = $pdf instanceof UploadedFile ? $pdf->getRealPath() : $pdf;

        if (! $path) {
            throw new RuntimeException("PDF faylni o'qib bo'lmadi.");
        }

        try {
            $text = $this->parser->parseFile($path)->getText();
        } catch (\Throwable $exception) {
            throw new RuntimeException('PDF parsing jarayonida xatolik yuz berdi.', previous: $exception);
        }

        $text = trim($text);

        if ($text === '') {
            throw new RuntimeException('PDF ichidan matn topilmadi.');
        }

        return $text;
    }

    /**
     * Extract student details from transcript text.
     *
     * @return array{name:string,faculty:string,major:string}
     */
    public function extractStudentData(string $text): array
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        return [
            'name' => $this->extractLabelValue($lines, [
                'f.i.sh.',
                'f.i.sh',
                'fish',
                'fio',
                'full name',
            ]),
            'faculty' => $this->extractLabelValue($lines, [
                'fakultet',
                'college',
            ]),
            'major' => $this->extractLabelValue($lines, [
                "yo'nalish",
                'yonalish',
                'mutaxassislik',
                'major',
                'direction',
            ]),
        ];
    }

    /**
     * Extract normalized subject names from transcript text.
     *
     * @return list<string>
     */
    public function extractSubjectsFromText(string $text, ?int $course = null): array
    {
        $subjects = [];
        $buffer = '';
        $preparedText = $this->prepareTranscriptBody($text, $course);

        foreach ($this->prepareTranscriptLines($preparedText) as $line) {
            if ($this->startsNewIndexedEntry($line) && $buffer !== '') {
                $this->addPreparedSubject($subjects, $buffer);
                $buffer = '';
            }

            $buffer = trim($buffer === '' ? $line : $buffer.' '.$line);

            if (! $this->looksLikeCompletedSubjectEntry($buffer)) {
                continue;
            }

            $this->addPreparedSubject($subjects, $buffer);
            $buffer = '';
        }

        if ($buffer !== '') {
            $this->addPreparedSubject($subjects, $buffer);
        }

        if ($subjects !== []) {
            return $subjects;
        }

        return $this->extractSubjectsFromFlattenedText($preparedText);
    }

    /**
     * @return array<int, list<string>>
     */
    public function extractSubjectsBySemesterFromText(string $text, ?int $course = null): array
    {
        $subjectsBySemester = [];
        $buffer = '';
        $activeSemester = null;
        $preparedText = $this->prepareTranscriptBodyWithSemesters($text, $course);

        foreach ($this->prepareTranscriptLines($preparedText) as $line) {
            if (preg_match('/\b(?<semester>\d{1,2})[\-\s]*semestr\b/ui', $line, $matches)) {
                $activeSemester = (int) ($matches['semester'] ?? 0);
                $buffer = '';

                continue;
            }

            if (! is_int($activeSemester) || $activeSemester < 1) {
                continue;
            }

            if ($this->startsNewIndexedEntry($line) && $buffer !== '') {
                $this->addPreparedSubjectToSemester($subjectsBySemester, $activeSemester, $buffer);
                $buffer = '';
            }

            $buffer = trim($buffer === '' ? $line : $buffer.' '.$line);

            if (! $this->looksLikeCompletedSubjectEntry($buffer)) {
                continue;
            }

            $this->addPreparedSubjectToSemester($subjectsBySemester, $activeSemester, $buffer);
            $buffer = '';
        }

        if ($buffer !== '' && is_int($activeSemester) && $activeSemester > 0) {
            $this->addPreparedSubjectToSemester($subjectsBySemester, $activeSemester, $buffer);
        }

        ksort($subjectsBySemester);

        return collect($subjectsBySemester)
            ->map(fn (array $subjects): array => array_values($subjects))
            ->all();
    }

    /**
     * Debug helper for inspecting transcript parsing stages.
     *
     * @return array{
     *     prepared_text:string,
     *     prepared_lines:list<string>,
     *     extracted_subjects:list<string>
     * }
     */
    public function debugExtraction(string $text, ?int $course = null): array
    {
        $preparedText = $this->prepareTranscriptBody($text, $course);

        return [
            'prepared_text' => $preparedText,
            'prepared_lines' => $this->prepareTranscriptLines($preparedText),
            'extracted_subjects' => $this->extractSubjectsFromText($text, $course),
        ];
    }

    private function addPreparedSubject(array &$subjects, string $entry): void
    {
        $normalized = $this->extractNormalizedSubjectFromEntry($entry);

        if ($this->shouldIgnoreSubject($normalized)) {
            return;
        }

        $subjects[] = $normalized;
    }

    /**
     * @param  array<int, array<string, string>>  $subjectsBySemester
     */
    private function addPreparedSubjectToSemester(array &$subjectsBySemester, int $semester, string $entry): void
    {
        $normalized = $this->extractNormalizedSubjectFromEntry($entry);

        if ($this->shouldIgnoreSubject($normalized)) {
            return;
        }

        $subjectsBySemester[$semester] ??= [];
        $subjectsBySemester[$semester][$normalized] = $normalized;
    }

    private function extractNormalizedSubjectFromEntry(string $entry): string
    {
        if (! preg_match(self::SUBJECT_ENTRY_PATTERN, trim($entry), $matches)) {
            return '';
        }

        return $this->normalizer->normalize($matches['subject'] ?? '');
    }

    /**
     * @return list<string>
     */
    private function prepareTranscriptLines(string $text): array
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        return array_values(array_filter(array_map(function (string $line): string {
            $line = trim(preg_replace('/\s+/u', ' ', $line) ?? $line);

            return $line;
        }, $lines)));
    }

    private function startsNewIndexedEntry(string $line): bool
    {
        return (bool) preg_match('/^\d{1,3}(?:\s+(?=[\p{L}(])|(?=[\p{L}(])|\s*$)/u', $line);
    }

    private function looksLikeCompletedSubjectEntry(string $line): bool
    {
        return (bool) preg_match(
            '/^(?:\d{1,3}(?:\s+(?=[\p{L}(])|(?=[\p{L}(])))?(?:\p{L}|[\p{L}(]).+?\s+(?:(?:\d+(?:[.,]\d+)?)\s*\/\s*)?(?:\d+(?:[.,]\d+)?)\s+(?:(?:\d{1,3})\s*\/\s*)?(?:\d{1,3}|[A-F](?:\+|-)?|[oO])\s*$/u',
            $line,
        );
    }

    /**
     * @return list<string>
     */
    private function extractSubjectsFromFlattenedText(string $text): array
    {
        $flattened = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $flattened = trim($flattened);

        if ($flattened === '') {
            return [];
        }

        $chunks = preg_split('/(?=\d{1,3}(?:\s+(?=[\p{L}(])|(?=[\p{L}(])))/u', $flattened) ?: [];
        $subjects = [];

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);

            if (! preg_match('/^\d{1,3}(?:\s+(?=[\p{L}(])|(?=[\p{L}(]))/u', $chunk)) {
                continue;
            }

            if (! preg_match(
                '/^\d{1,3}(?:\s+(?=[\p{L}(])|(?=[\p{L}(]))(?<subject>.+?)\s+\d+(?:[.,]\d+)?\s*\/\s*\d+(?:[.,]\d+)?\s+\d{1,3}\s*\/\s*(?:\d{1,3}|[A-F](?:\+|-)?|[oO])\s*$/u',
                $chunk,
                $matches
            )) {
                continue;
            }

            $normalized = $this->normalizer->normalize($matches['subject'] ?? '');

            if ($this->shouldIgnoreSubject($normalized)) {
                continue;
            }

            $subjects[] = $normalized;
        }

        return array_values($subjects);
    }

    private function extractLabelValue(array $lines, array $labels): string
    {
        foreach ($lines as $line) {
            $line = trim($line);

            if (! str_contains($line, ':')) {
                continue;
            }

            [$rawLabel, $rawValue] = array_pad(explode(':', $line, 2), 2, '');
            $normalizedLabel = $this->normalizeMetadataText($rawLabel);

            foreach ($labels as $label) {
                if (! str_contains($normalizedLabel, $this->normalizeMetadataText($label))) {
                    continue;
                }

                return $this->cleanMetadataValue($rawValue);
            }
        }

        return '';
    }

    private function truncateAtStopWords(string $text): string
    {
        return preg_split('/\b(?:gpa|imzo|tasdiqlayman)\b/ui', $text, 2)[0] ?? $text;
    }

    private function stripNoise(string $text): string
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        $filtered = array_filter($lines, function (string $line): bool {
            $normalizedLine = mb_strtolower(trim($line));

            if ($normalizedLine === '') {
                return false;
            }

            return ! preg_match(
                '/(?:\bsemestr\b|\bsemester\b|fan nomi|name of course|qo\'qon universiteti|andijon filiali|tug\'ilgan sana|fakultet|yo\'nalish|gpa|imzo|baholash tizimi|grading system comparison|jami\s*\/\s*total)/u',
                $normalizedLine
            );
        });

        return implode("\n", $filtered);
    }

    private function prepareTranscriptBody(string $text, ?int $course = null): string
    {
        $text = $this->truncateAtStopWords($text);
        $text = preg_split('/baholash tizimi|grading system comparison/ui', $text, 2)[0] ?? $text;
        $text = $this->extractCourseSection($text, $course);

        return $this->stripNoise($text);
    }

    private function prepareTranscriptBodyWithSemesters(string $text, ?int $course = null): string
    {
        $text = $this->truncateAtStopWords($text);
        $text = preg_split('/baholash tizimi|grading system comparison/ui', $text, 2)[0] ?? $text;

        return $this->extractCourseSection($text, $course);
    }

    private function extractCourseSection(string $text, ?int $course): string
    {
        return $this->trimTranscriptFromFirstSemester($text);
    }

    private function trimTranscriptFromFirstSemester(string $text): string
    {
        $startOffset = $this->semesterOffset($text, 1);

        if ($startOffset === null) {
            return $text;
        }

        return substr($text, $startOffset) ?: $text;
    }

    private function semesterOffset(string $text, int $semester): ?int
    {
        $pattern = '/\b'.preg_quote((string) $semester, '/').'[\-\s]*semestr\b/ui';

        preg_match($pattern, $text, $matches, PREG_OFFSET_CAPTURE);

        return $matches[0][1] ?? null;
    }

    private function cleanMetadataValue(string $value): string
    {
        $value = trim($value);
        $value = str_replace(['`', '’', 'ʻ', 'ʼ', '‘'], "'", $value);
        $value = preg_replace('/\s*\/\s*$/u', '', $value) ?? $value;
        $value = preg_replace('/\s*\/\s*.+$/u', '', $value) ?? $value;

        return trim($value);
    }

    private function normalizeMetadataText(string $value): string
    {
        $value = mb_strtolower($value);
        $value = str_replace(['`', '’', 'ʻ', 'ʼ', '‘'], "'", $value);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function shouldIgnoreSubject(string $subject): bool
    {
        if ($subject === '') {
            return true;
        }

        return (bool) preg_match(
            '/^(?:fan nomi|name of course|fakultet|yo\'nalish|talaba|student|gpa|imzo)$/u',
            $subject,
        );
    }
}
