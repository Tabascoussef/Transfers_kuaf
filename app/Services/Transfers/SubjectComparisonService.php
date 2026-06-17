<?php

namespace App\Services\Transfers;

use App\Models\Subject;
use App\Support\Transfers\SubjectNameNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SubjectComparisonService
{
    public function __construct(
        private readonly SubjectNameNormalizer $normalizer,
    ) {}

    /**
     * Compare extracted transcript subjects with the new university subject list.
     *
     * @param  list<string>  $extractedSubjects
     * @param  non-empty-string  $major
     * @param  non-empty-string  $educationForm
     * @param  int  $course
     * @return array{
     *     subjects_extracted:list<string>,
     *     matched_subjects:list<string>,
     *     missing_in_new_university:list<string>,
     *     extra_in_new_university:list<string>,
     *     semester_breakdown:list<array{
     *         semester:int,
     *         course:int,
     *         extracted_count:int,
     *         matched_count:int,
     *         missing_count:int,
     *         extra_count:int,
     *         extracted_subjects:list<string>,
     *         matched_subjects:list<string>,
     *         missing_subjects:list<string>,
     *         extra_subjects:list<string>
     *     }>
     * }
     */
    public function compareWithDatabase(
        array $extractedSubjects,
        string $major,
        string $educationForm,
        int $course,
        array $subjectsBySemester = [],
    ): array {
        if ($subjectsBySemester !== []) {
            $filteredSemesters = [];
            foreach ($subjectsBySemester as $sem => $subs) {
                if ($this->courseForSemester((int) $sem) === $course) {
                    $filteredSemesters[$sem] = $subs;
                }
            }
            $subjectsBySemester = $filteredSemesters;

            $extractedSubjects = [];
            foreach ($subjectsBySemester as $subs) {
                $extractedSubjects = array_merge($extractedSubjects, $subs);
            }
            $extractedSubjects = array_values($extractedSubjects);
        }

        $activeSemesters = $subjectsBySemester !== [] ? array_keys($subjectsBySemester) : [];

        $query = Subject::query()
            ->select(['id', 'name', 'course', 'semester', 'credit'])
            ->where('major', $major)
            ->where('education_form', $educationForm)
            ->where('course', $course);

        if ($subjectsBySemester !== [] && count($activeSemesters) > 0) {
            $query->whereIn('semester', $activeSemesters);
        }

        $databaseSubjects = $query
            ->orderBy('course')
            ->orderBy('id')
            ->get();

        $normalizedDatabaseSubjects = $databaseSubjects->map(function (Subject $subject): array {
            return [
                'id' => $subject->id,
                'name' => $subject->name,
                'course' => (int) $subject->course,
                'semester' => $subject->semester !== null ? (int) $subject->semester : null,
                'normalized_name' => $this->normalizer->normalize($subject->name),
            ];
        });

        $matched = [];
        $missing = [];
        $matchedIds = [];

        foreach ($extractedSubjects as $subject) {
            $normalizedSubject = $this->normalizer->normalize($subject);

            $match = $this->findMatch($normalizedSubject, $normalizedDatabaseSubjects);

            if ($match === null) {
                $missing[] = $normalizedSubject;

                continue;
            }

            $matched[] = $match['name'];
            $matchedIds[$match['id']] = true;
        }

        $extra = $normalizedDatabaseSubjects
            ->reject(fn (array $subject): bool => isset($matchedIds[$subject['id']]))
            ->map(function (array $subject) use ($normalizedDatabaseSubjects): array {
                $count = $normalizedDatabaseSubjects
                    ->where('normalized_name', $subject['normalized_name'])
                    ->count();

                return [
                    'name' => $subject['name'],
                    'is_repeated' => $count > 1,
                ];
            })
            ->values()
            ->all();

        return [
            'subjects_extracted' => $extractedSubjects,
            'matched_subjects' => $matched,
            'missing_in_new_university' => $missing,
            'extra_in_new_university' => $extra,
            'semester_breakdown' => $this->buildSemesterBreakdown($subjectsBySemester, $normalizedDatabaseSubjects, $matchedIds),
        ];
    }

    /**
     * @param  array<int, list<string>>  $subjectsBySemester
     * @param  Collection<int, array{id:int,name:string,course:int,normalized_name:string}>  $databaseSubjects
     * @param  array<int, bool>  $overallMatchedIds
     * @return list<array{
     *     semester:int,
     *     course:int,
     *     extracted_count:int,
     *     matched_count:int,
     *     missing_count:int,
     *     extra_count:int,
     *     extracted_subjects:list<string>,
     *     matched_subjects:list<string>,
     *     missing_subjects:list<string>,
     *     extra_subjects:list<string>
     * }>
     */
    private function buildSemesterBreakdown(array $subjectsBySemester, Collection $databaseSubjects, array $overallMatchedIds = []): array
    {
        if ($subjectsBySemester === []) {
            return [];
        }

        ksort($subjectsBySemester);
        $breakdown = [];

        foreach ($subjectsBySemester as $semester => $subjects) {
            $course = $this->courseForSemester((int) $semester);
            $courseSubjects = $databaseSubjects
                ->where('course', $course)
                ->values();
            $matchedSubjects = [];
            $missingSubjects = [];
            $matchedIds = [];

            foreach ($subjects as $subject) {
                $normalizedSubject = $this->normalizer->normalize($subject);
                $match = $this->findMatch($normalizedSubject, $courseSubjects);

                if ($match === null) {
                    $missingSubjects[] = $normalizedSubject;

                    continue;
                }

                $matchedSubjects[] = $match['name'];
                $matchedIds[$match['id']] = true;
            }

            $missingSubjects = array_values($missingSubjects);
            $matchedSubjects = array_values($matchedSubjects);
            $extraSubjects = $courseSubjects
                ->reject(fn (array $subject): bool => isset($overallMatchedIds[$subject['id']]))
                ->pluck('name')
                ->values()
                ->all();

            $breakdown[] = [
                'semester' => (int) $semester,
                'course' => $course,
                'extracted_count' => count($subjects),
                'matched_count' => count($matchedSubjects),
                'missing_count' => count($missingSubjects),
                'extra_count' => count($extraSubjects),
                'extracted_subjects' => array_values($subjects),
                'matched_subjects' => $matchedSubjects,
                'missing_subjects' => $missingSubjects,
                'extra_subjects' => $extraSubjects,
            ];
        }

        return $breakdown;
    }

    private function courseForSemester(int $semester): int
    {
        return intdiv(max(1, $semester) - 1, 2) + 2;
    }

    /**
     * @param  Collection<int, array{id:int,name:string,course:int,normalized_name:string}>  $databaseSubjects
     * @return array{id:int,name:string,course:int,normalized_name:string}|null
     */
    private function findMatch(string $subject, Collection $databaseSubjects): ?array
    {
        $exactMatch = $databaseSubjects->firstWhere('normalized_name', $subject);

        if ($exactMatch !== null) {
            return $exactMatch;
        }

        $bestMatch = null;
        $bestScore = 0.0;
        $asciiSubject = Str::ascii($subject);
        $subjectTokens = $this->tokenize($subject);

        foreach ($databaseSubjects as $candidate) {
            similar_text($asciiSubject, Str::ascii($candidate['normalized_name']), $textSimilarity);

            $tokenSimilarity = $this->tokenSimilarity($subjectTokens, $this->tokenize($candidate['normalized_name']));
            $score = max($textSimilarity / 100, $tokenSimilarity);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $candidate;
            }
        }

        if ($bestScore < 0.88) {
            return null;
        }

        return $bestMatch;
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $value): array
    {
        return array_values(array_filter(explode(' ', $value)));
    }

    /**
     * @param  list<string>  $left
     * @param  list<string>  $right
     */
    private function tokenSimilarity(array $left, array $right): float
    {
        if ($left === [] || $right === []) {
            return 0.0;
        }

        $intersection = count(array_intersect($left, $right));
        $union = count(array_unique([...$left, ...$right]));

        return $union > 0 ? $intersection / $union : 0.0;
    }
}
