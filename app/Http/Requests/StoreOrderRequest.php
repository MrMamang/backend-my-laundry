<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'weight_or_qty' => ['required', 'numeric', 'min:0.1', 'max:500'],
            'is_delivery' => ['required', 'boolean'],
            'pickup_latitude' => ['nullable', 'required_if:is_delivery,true', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['nullable', 'required_if:is_delivery,true', 'numeric', 'between:-180,180'],
            'address_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
