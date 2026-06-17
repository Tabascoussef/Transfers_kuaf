<?php

use App\Models\Subject;
use App\Services\Transfers\SubjectExtractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery\MockInterface;

uses(RefreshDatabase::class);

test('it returns transcript comparison payload', function () {
    Subject::query()->create([
        'name' => 'Tibbiy biologiya',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
        'semester' => 1,
        'credit' => 6,
    ]);
    Subject::query()->create([
        'name' => 'Matematika I',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
        'semester' => 1,
        'credit' => 4,
    ]);
    Subject::query()->create([
        'name' => 'Fizika',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
        'semester' => 1,
        'credit' => 5,
    ]);

    $transcriptText = <<<'TEXT'
F.I.Sh.: Valijonov Vali
Fakultet: Tibbiyot
Yo'nalish: Davolash ishi
1 Tibbiy biologiya / Medical biology 6 95
2 Matematika I / Mathematics I 4 90
3 Biokimyo / Biochemistry 5 89
GPA: 3.8
TEXT;

    $this->mock(SubjectExtractionService::class, function (MockInterface $mock) use ($transcriptText): void {
        $mock->shouldReceive('extractTextFromPdf')->once()->andReturn($transcriptText);
        $mock->shouldReceive('extractStudentData')->once()->with($transcriptText)->andReturn([
            'name' => 'Valijonov Vali',
            'faculty' => 'Tibbiyot',
            'major' => 'Davolash ishi',
        ]);
        $mock->shouldReceive('extractSubjectsFromText')->once()->with($transcriptText)->andReturn([
            'tibbiy biologiya',
            'matematika 1',
            'biokimyo',
        ]);
        $mock->shouldReceive('extractSubjectsBySemesterFromText')->once()->with($transcriptText)->andReturn([
            1 => [
                'tibbiy biologiya',
                'matematika 1',
                'biokimyo',
            ],
        ]);
        $mock->shouldReceive('debugExtraction')->andReturn([
            'prepared_text' => $transcriptText,
            'prepared_lines' => explode("\n", $transcriptText),
            'extracted_subjects' => [
                'tibbiy biologiya',
                'matematika 1',
                'biokimyo',
            ],
        ]);
    });

    $this->withoutExceptionHandling();
    $this->withoutMiddleware();
    $response = $this->postJson(route('transfer.compare'), [
        'pdf' => UploadedFile::fake()->create('transcript.pdf', 100, 'application/pdf'),
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
    ]);

    $response
        ->assertSuccessful()
        ->assertJson([
            'student' => [
                'name' => 'Valijonov Vali',
                'faculty' => 'Tibbiyot',
                'major' => 'Davolash ishi',
            ],
            'subjects_extracted' => [
                'tibbiy biologiya',
                'matematika 1',
                'biokimyo',
            ],
            'matched_subjects' => [
                'Tibbiy biologiya',
                'Matematika I',
            ],
            'missing_in_new_university' => [
                'biokimyo',
            ],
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
                    'extracted_subjects' => [
                        'tibbiy biologiya',
                        'matematika 1',
                        'biokimyo',
                    ],
                    'matched_subjects' => [
                        'Tibbiy biologiya',
                        'Matematika I',
                    ],
                    'missing_subjects' => [
                        'biokimyo',
                    ],
                    'extra_subjects' => [
                        'Fizika',
                    ],
                ],
            ],
        ]);
});

test('it validates transcript uploads', function () {
    $this->withoutExceptionHandling();
    $this->withoutMiddleware();
    $response = $this->postJson(route('transfer.compare'), [
        'pdf' => UploadedFile::fake()->create('transcript.txt', 10, 'text/plain'),
    ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['pdf', 'major', 'education_form', 'course']);
});

test('it returns available subject filters', function () {
    Subject::query()->create([
        'name' => 'Falsafa',
        'major' => 'Davolash ishi',
        'education_form' => 'Kunduzgi',
        'course' => 2,
        'credit' => 4,
    ]);
    Subject::query()->create([
        'name' => 'Noorganik kimyo',
        'major' => 'Farmatsiya',
        'education_form' => 'Kunduzgi',
        'course' => 3,
        'credit' => 6,
    ]);

    $this->getJson(route('transfer.filters'))
        ->assertSuccessful()
        ->assertJson([
            'catalog' => [
                [
                    'major' => 'Davolash ishi',
                    'education_form' => 'Kunduzgi',
                    'course' => 2,
                ],
                [
                    'major' => 'Farmatsiya',
                    'education_form' => 'Kunduzgi',
                    'course' => 3,
                ],
            ],
        ]);
});
