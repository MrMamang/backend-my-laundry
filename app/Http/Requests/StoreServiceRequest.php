<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service_name' => ['required', 'string', 'max:120'],
            'unit' => ['required', Rule::in(['kg', 'pcs'])],
            'price_per_unit' => ['required', 'numeric', 'min:500'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:240'],
        ];
    }
}
