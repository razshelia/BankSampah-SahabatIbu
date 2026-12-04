<?php

namespace App\Http\Requests\Admin;

use App\Rules\DecimalValue;
use Illuminate\Foundation\Http\FormRequest;

class StoreHargaSampahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis_sampah_id' => ['required', 'exists:jenis_sampah,id'],
            'harga_per_kg' => ['required', 'gt:0', new DecimalValue('9999999999.99', 2)],
            'berlaku_mulai' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'harga_per_kg.gt' => 'Harga per satuan harus lebih besar dari 0.',
            'harga_per_kg.decimal_value' => 'Harga per satuan harus berupa angka dengan maksimal dua angka di belakang koma dan tidak melebihi Rp 9.999.999.999,99.',
        ];
    }
}
