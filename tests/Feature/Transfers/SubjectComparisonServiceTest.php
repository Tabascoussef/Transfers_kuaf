<?php

use App\Models\Subject;
use App\Services\Transfers\SubjectComparisonService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('it compares extracted subjects with database subjects using normalization and fuzzy matching', function () {
    Subject::query()->create([
        'name' => 'Matematika I',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
        'semester' => 1,
        'credit' => 4,
    ]);
    Subject::query()->create([
        'name' => 'Tibbiy biologiya',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
        'semester' => 1,
        'credit' => 6,
    ]);
    Subject::query()->create([
        'name' => 'Fizika',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
        'semester' => 1,
        'credit' => 5,
    ]);
    Subject::query()->create([
        'name' => 'Farmakologiya',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 4,
        'semester' => 5,
        'credit' => 3,
    ]);

    $service = app(SubjectComparisonService::class);

    $result = $service->compareWithDatabase([
        'matematika 1',
        'tibbiy biologiya',
        'biokimyo',
    ], 'Davolash ishi', 'Kunduzgi', 2, [
        1 => [
            'matematika 1',
            'tibbiy biologiya',
            'biokimyo',
        ],
        5 => [
            'farmakologiya',
        ],
    ]);

    expect($result)->toBe([
        'subjects_extracted' => ['matematika 1', 'tibbiy biologiya', 'biokimyo'],
        'matched_subjects' => ['Matematika I', 'Tibbiy biologiya'],
        'missing_in_new_university' => ['biokimyo'],
        'extra_in_new_university' => [
            ['name' => 'Fizika', 'is_repeated' => false],
        ],
        'semester_breakdown' => [
            [
                'semester' => 1,
                'course' => 2,
                'extracted_count' => 3,
                'matched_count' => 2,
                'missing_count' => 1,
                'extra_count' => 1,
                'extracted_subjects' => ['matematika 1', 'tibbiy biologiya', 'biokimyo'],
                'matched_subjects' => ['Matematika I', 'Tibbiy biologiya'],
                'missing_subjects' => ['biokimyo'],
                'extra_subjects' => ['Fizika'],
            ],
        ],
    ]);
});
