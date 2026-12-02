<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExamSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'exam_type_id' => 'required|exists:exam_types,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'exam_package_id' => 'nullable|exists:exam_packages,id',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'duration' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'target_kelas' => 'nullable|string|max:20',
            'kkm' => 'nullable|integer|min:0|max:100',
            'is_active' => 'nullable|boolean',
            'show_score' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'Waktu Selesai harus setelah Waktu Mulai.',
            'start_time.required' => 'Waktu Mulai wajib diisi.',
            'end_time.required' => 'Waktu Selesai wajib diisi.',
        ];
    }
}
