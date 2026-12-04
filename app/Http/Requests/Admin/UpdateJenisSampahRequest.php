<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJenisSampahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $jenis = $this->route('jenis');

        return [
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_sampah', 'nama')->ignore($jenis->id)],
            'satuan' => ['required', 'string', 'max:10', 'regex:/^[\pL\pN.\/ ]+$/u'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Jenis sampah dengan nama itu sudah ada.',
            'satuan.regex' => 'Satuan hanya boleh berisi huruf, angka, titik, atau garis miring.',
        ];
    }
}
