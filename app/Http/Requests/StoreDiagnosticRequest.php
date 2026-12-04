<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiagnosticRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('diagnostic.manage');
    }

    public function rules(): array
    {
        return [
            'diagnosis' => ['required', 'string', 'min:5', 'max:3000'],
            'damage_level' => ['nullable', 'in:ringan,sedang,berat'],
            'recommended_action' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
