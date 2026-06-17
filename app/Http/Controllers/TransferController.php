<?php

namespace App\Http\Controllers;

use App\Http\Requests\Transfers\CompareTranscriptRequest;
use App\Services\Transfers\SubjectCatalogService;
use App\Services\Transfers\SubjectComparisonService;
use App\Services\Transfers\SubjectExtractionService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TransferController extends Controller
{
    public function __construct(
        private readonly SubjectCatalogService $subjectCatalogService,
        private readonly SubjectExtractionService $subjectExtractionService,
        private readonly SubjectComparisonService $subjectComparisonService,
    ) {}

    public function filters(Request $request): JsonResponse
    {
        return response()->json($this->subjectCatalogService->getFilterOptions());
    }

    /**
     * Compare transcript subjects against the new university subjects table.
     */
    public function compare(CompareTranscriptRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $major = $validated['major'];
        $educationForm = $validated['education_form'];
        $course = (int) $validated['course'];

        if (! $this->subjectCatalogService->hasSubjectsFor($major, $educationForm, $course)) {
            return response()->json([
                'message' => 'Tanlangan yo‘nalish, ta’lim shakli va kurs uchun fanlar bazasi topilmadi.',
                'errors' => [
                    'major' => ['Tanlangan filterlar uchun fanlar mavjud emas.'],
                ],
            ], 422);
        }

        try {
            $text = $this->subjectExtractionService->extractTextFromPdf($request->file('pdf'));
            $student = $this->subjectExtractionService->extractStudentData($text);
            $subjects = $this->subjectExtractionService->extractSubjectsFromText($text);
            $subjectsBySemester = $this->subjectExtractionService->extractSubjectsBySemesterFromText($text);
            $comparison = $this->subjectComparisonService->compareWithDatabase(
                $subjects,
                $major,
                $educationForm,
                $course,
                $subjectsBySemester,
            );
            $debugExtraction = app()->hasDebugModeEnabled()
                ? $this->subjectExtractionService->debugExtraction($text)
                : null;

            if ($subjects === []) {
                Log::warning('Transcript yielded no extracted subjects.', [
                    'student' => $student,
                    'text_excerpt' => mb_substr(preg_replace('/\s+/u', ' ', $text) ?? $text, 0, 2000),
                    'debug_extraction' => $debugExtraction,
                ]);
            }

            return response()->json([
                'student' => $student,
                'debug_excerpt' => app()->hasDebugModeEnabled()
                    ? mb_substr(preg_replace('/\s+/u', ' ', $text) ?? $text, 0, 2000)
                    : null,
                'debug_extraction' => $debugExtraction,
                ...$comparison,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        } catch (QueryException $exception) {
            Log::warning('Transcript comparison database error.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Subjectlar bazasi hali tayyor emas. Avval `subjects` jadvalini yaratib, yangi universitet fanlarini yuklang.',
            ], 422);
        } catch (\Throwable $exception) {
            Log::error('Transcript comparison failed.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Transcriptni qayta ishlashda kutilmagan xatolik yuz berdi.',
            ], 500);
        }
    }
}
