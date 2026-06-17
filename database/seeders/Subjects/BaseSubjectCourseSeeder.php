<?php

namespace Database\Seeders\Subjects;

use App\Models\Subject;
use Illuminate\Database\Seeder;

abstract class BaseSubjectCourseSeeder extends Seeder
{
    /**
     * @param  list<array{name:string,credit:int|float}>  $subjects
     */
    protected function seedCourse(string $major, string $educationForm, int $course, array $subjects): void
    {
        $semA = ($course - 2) * 2 + 1;
        $semB = ($course - 2) * 2 + 2;

        $total = count($subjects);
        $half = (int) ceil($total / 2);

        $payload = collect($subjects)
            ->values()
            ->map(function (array $subject, int $index) use ($major, $educationForm, $course, $semA, $semB, $half): array {
                $semester = $subject['semester'] ?? ($index < $half ? $semA : $semB);

                return [
                    'name' => $subject['name'],
                    'faculty' => null,
                    'major' => $major,
                    'education_form' => $educationForm,
                    'course' => $course,
                    'semester' => $semester,
                    'credit' => $subject['credit'],
                ];
            })
            ->unique(fn (array $subject): string => implode('|', [
                $subject['major'],
                $subject['education_form'],
                $subject['course'],
                $subject['semester'],
                $subject['name'],
            ]))
            ->values()
            ->all();

        Subject::query()->upsert(
            $payload,
            ['name', 'major', 'education_form', 'course', 'semester'],
            ['faculty', 'credit'],
        );
    }
}
