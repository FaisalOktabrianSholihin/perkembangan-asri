<?php

namespace App\Http\Requests;

use App\Enums\ModuleStatus;
use App\Models\ProgressReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProgressReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Hilangkan baris modul yang kosong (belum dipilih) sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $updates = $this->input('updates');

        if (is_array($updates)) {
            $this->merge([
                'updates' => array_values(array_filter(
                    $updates,
                    static fn ($row): bool => is_array($row) && filled($row['module_id'] ?? null),
                )),
            ]);
        }

        $newModules = $this->input('new_modules');

        if (is_array($newModules)) {
            $this->merge([
                'new_modules' => array_values(array_filter(
                    $newModules,
                    static fn ($row): bool => is_array($row) && filled($row['name'] ?? null),
                )),
            ]);
        }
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
            'updates' => ['nullable', 'array'],
            'updates.*.module_id' => ['required', 'integer', 'distinct', 'exists:modules,id'],
            'updates.*.status' => ['required', Rule::enum(ModuleStatus::class)],
            'updates.*.notes' => ['nullable', 'string', 'max:255'],
            'deletes' => ['nullable', 'array'],
            'deletes.*' => ['integer', 'distinct', 'exists:modules,id'],
            'new_modules' => ['nullable', 'array'],
            'new_modules.*.division_id' => ['required', 'integer', 'exists:divisions,id'],
            'new_modules.*.menu' => ['required', 'string', 'max:255'],
            'new_modules.*.name' => ['required', 'string', 'max:255'],
            'new_modules.*.status' => ['required', Rule::enum(ModuleStatus::class)],
            'new_modules.*.notes' => ['nullable', 'string', 'max:255'],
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
            'updates.*.module_id.distinct' => 'Ada modul yang dipilih lebih dari sekali.',
            'updates.*.module_id.exists' => 'Modul yang dipilih tidak ditemukan.',
            'updates.*.status.required' => 'Status baru modul wajib dipilih.',
            'new_modules.*.division_id.required' => 'Divisi untuk modul baru wajib dipilih.',
            'new_modules.*.menu.required' => 'Menu untuk modul baru wajib diisi.',
        ];
    }
}
