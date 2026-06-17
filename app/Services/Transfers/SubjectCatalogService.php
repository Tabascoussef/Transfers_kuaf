<?php

namespace App\Services\Transfers;

use App\Models\Subject;

class SubjectCatalogService
{
    /**
     * @return array{
     *     catalog:list<array{major:string,education_form:string,course:int}>
     * }
     */
    public function getFilterOptions(): array
    {
        $catalog = Subject::query()
            ->select(['major', 'education_form', 'course'])
            ->whereNotNull('major')
            ->whereNotNull('education_form')
            ->whereNotNull('course')
            ->distinct()
            ->orderBy('course')
            ->orderBy('major')
            ->orderBy('education_form')
            ->get()
            ->map(fn (Subject $subject): array => [
                'major' => (string) $subject->major,
                'education_form' => (string) $subject->education_form,
                'course' => (int) $subject->course,
            ])
            ->values()
            ->all();

        return [
            'catalog' => $catalog,
        ];
    }

    public function hasSubjectsFor(string $major, string $educationForm, int $course): bool
    {
        return Subject::query()
            ->where('major', $major)
            ->where('education_form', $educationForm)
            ->where('course', $course)
            ->exists();
    }

    public function hasSubjectsForProgram(string $major, string $educationForm): bool
    {
        return Subject::query()
            ->where('major', $major)
            ->where('education_form', $educationForm)
            ->exists();
    }
}
