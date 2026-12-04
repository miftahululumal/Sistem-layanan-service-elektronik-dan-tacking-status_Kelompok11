<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('estimate.propose');
    }

    public function rules(): array
    {
        return [
            'diagnostic_id' => ['required', 'integer'],
            'labor_cost' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'parts_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }
}
