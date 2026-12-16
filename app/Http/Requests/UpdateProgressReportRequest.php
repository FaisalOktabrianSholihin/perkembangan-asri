<?php

namespace App\Http\Requests;

use App\Models\ProgressReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProgressReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'report_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'minutes' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'division_notes' => ['nullable', 'array'],
            'division_notes.*.name' => ['required', 'string', 'max:255'],
            'division_notes.*.status' => ['nullable', Rule::in(ProgressReport::AUDIT_STATUSES)],
            'division_notes.*.note' => ['nullable', 'string', 'max:500'],
            'remove_minutes' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'report_date.required' => 'Tanggal laporan / rapat wajib diisi.',
            'title.required' => 'Judul laporan wajib diisi.',
            'minutes.mimes' => 'File risalah harus berformat PDF, Word (doc/docx), atau gambar (jpg/png).',
            'minutes.max' => 'Ukuran file risalah maksimal 10 MB.',
        ];
    }
}
