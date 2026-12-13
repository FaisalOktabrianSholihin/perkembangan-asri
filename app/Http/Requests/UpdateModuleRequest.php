<?php

namespace App\Http\Requests;

use App\Enums\ModuleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModuleRequest extends FormRequest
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
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
            'menu' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(ModuleStatus::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'division_id.required' => 'Divisi wajib dipilih.',
            'division_id.exists' => 'Divisi tidak ditemukan.',
            'menu.required' => 'Menu / sistem utama wajib diisi.',
            'name.required' => 'Nama modul wajib diisi.',
            'status.required' => 'Status modul wajib dipilih.',
        ];
    }
}
