<?php

namespace App\Http\Requests;

use App\Enums\ModuleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModuleStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(ModuleStatus::class)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
