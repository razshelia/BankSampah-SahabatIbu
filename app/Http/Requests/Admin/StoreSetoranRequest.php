<?php

namespace App\Http\Requests\Admin;

use App\Rules\DecimalValue;
use Illuminate\Foundation\Http\FormRequest;

class StoreSetoranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nasabah_id' => ['required', 'exists:nasabah,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.jenis_sampah_id' => ['required', 'exists:jenis_sampah,id'],
            'items.*.berat_kg' => ['nullable', 'gt:0', new DecimalValue('99999999.99', 2)],
        ];
    }

    public function messages(): array
    {
        return [
            'items.min' => 'Transaksi setoran harus memuat minimal 1 jenis sampah.',
            'items.*.berat_kg.gt' => 'Berat sampah harus lebih besar dari 0.',
            'items.*.berat_kg.decimal_value' => 'Berat sampah harus berupa angka dengan maksimal dua angka di belakang koma dan tidak melebihi 99.999.999,99 kg.',
        ];
    }
}
