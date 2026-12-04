<?php

namespace App\Http\Requests\Auth;

use App\Enums\StatusNasabah;
use App\Support\AlamatNasabah;
use Illuminate\Foundation\Http\FormRequest;

class ResubmitRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'nasabah'
            && $this->user()->status === StatusNasabah::Ditolak;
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
            'telepon.regex' => 'Format nomor telepon hanya boleh berisi angka dan tanda +.',
        ];
    }
}
