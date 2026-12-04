<?php

namespace App\Http\Requests\Admin;

use App\Rules\DecimalValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJenisSampahRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
            'satuan' => is_string($this->input('satuan')) ? trim($this->input('satuan')) : $this->input('satuan'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_sampah', 'nama')],
            'satuan' => ['required', 'string', 'max:10', 'regex:/^[\pL\pN.\/ ]+$/u'],
            'harga_awal' => ['nullable', 'gt:0', new DecimalValue('9999999999.99', 2)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Jenis sampah dengan nama itu sudah ada.',
            'satuan.regex' => 'Satuan hanya boleh berisi huruf, angka, titik, atau garis miring.',
            'harga_awal.gt' => 'Harga awal harus lebih besar dari 0.',
            'harga_awal.decimal_value' => 'Harga awal harus berupa angka dengan maksimal dua angka di belakang koma dan tidak melebihi Rp 9.999.999.999,99.',
        ];
    }
}
