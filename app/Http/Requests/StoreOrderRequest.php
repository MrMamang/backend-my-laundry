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
            'service_id' => 'required|integer|exists:services,id',
            'weight_or_qty' => 'required|numeric|gt:0',
            'is_delivery' => 'required|boolean',
            'pickup_latitude' => 'required_if:is_delivery,true|nullable|numeric|between:-90,90',
            'pickup_longitude' => 'required_if:is_delivery,true|nullable|numeric|between:-180,180',
            'address_notes' => 'required_if:is_delivery,true|nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.exists' => 'Layanan yang dipilih tidak ditemukan.',
            'weight_or_qty.gt' => 'Berat atau jumlah cucian harus lebih dari 0.',
            'pickup_latitude.required_if' => 'Titik koordinat lintang GPS wajib diisi untuk layanan antar-jemput.',
            'pickup_longitude.required_if' => 'Titik koordinat bujur GPS wajib diisi untuk layanan antar-jemput.',
            'address_notes.required_if' => 'Catatan/patokan alamat wajib diisi untuk layanan antar-jemput.',
        ];
    }
}
