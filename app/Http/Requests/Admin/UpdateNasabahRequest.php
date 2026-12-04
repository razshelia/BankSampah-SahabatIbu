<?php

namespace App\Http\Requests\Admin;

use App\Support\AlamatNasabah;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNasabahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...AlamatNasabah::rules(),
        ];
    }

    public function messages(): array
    {
        return [
            ...AlamatNasabah::pesan(),
            'telepon.regex' => 'Nomor telepon hanya boleh memuat angka dan tanda +.',
        ];
    }
}
