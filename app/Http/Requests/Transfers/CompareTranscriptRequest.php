<?php

namespace App\Http\Requests\Transfers;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationRule;

class CompareTranscriptRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pdf' => ['required', 'file', 'mimetypes:application/pdf', 'max:10240'],
            'major' => ['required', 'string', 'max:255'],
            'education_form' => ['required', 'string', 'max:255'],
            'course' => ['required', 'integer', 'min:1', 'max:7'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pdf.required' => 'Akademik ma’lumotnoma PDF faylini yuklang.',
            'pdf.file' => 'Yuklangan hujjat fayl bo‘lishi kerak.',
            'pdf.mimetypes' => 'Faqat PDF formatdagi fayl qabul qilinadi.',
            'pdf.max' => 'PDF hajmi 10 MB dan oshmasligi kerak.',
            'major.required' => 'Yo‘nalishni tanlang.',
            'major.string' => 'Yo‘nalish noto‘g‘ri formatda yuborildi.',
            'education_form.required' => 'Ta’lim shaklini tanlang.',
            'education_form.string' => 'Ta’lim shakli noto‘g‘ri formatda yuborildi.',
            'course.required' => 'Kursni tanlang.',
            'course.integer' => 'Kurs raqam bo‘lishi kerak.',
            'course.min' => 'Kurs 1 dan kam bo‘lmasligi kerak.',
            'course.max' => 'Kurs 7 dan ko‘p bo‘lmasligi kerak.',
        ];
    }

    /**
     * Get custom validation attributes.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pdf' => 'PDF fayl',
            'major' => 'yo‘nalish',
            'education_form' => 'ta’lim shakli',
            'course' => 'kurs',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();
        $message = $errors->all()[0] ?? 'Yuborilgan ma\'lumotlar noto\'g\'ri.';

        throw new HttpResponseException(response()->json([
            'message' => $message,
            'errors' => $errors,
        ], 422));
    }
}
