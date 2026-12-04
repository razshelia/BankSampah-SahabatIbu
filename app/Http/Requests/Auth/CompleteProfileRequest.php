<?php

namespace App\Http\Requests\Auth;

use App\Support\AlamatNasabah;
use Illuminate\Foundation\Http\FormRequest;

class CompleteProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...AlamatNasabah::rules(),
            'persetujuan_privasi' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            ...AlamatNasabah::pesan(),
            'telepon.regex' => 'Format nomor telepon hanya boleh berisi angka dan tanda +.',
            'persetujuan_privasi.accepted' => 'Anda wajib menyetujui Kebijakan Privasi dan pemrosesan data pribadi untuk melanjutkan.',
        ];
    }
}
