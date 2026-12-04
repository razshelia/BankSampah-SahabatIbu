<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AnonymizeNasabahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'konfirmasi' => ['required', 'in:ANONIMKAN'],
        ];
    }

    public function messages(): array
    {
        return [
            'konfirmasi.in' => 'Ketik kata ANONIMKAN untuk mengonfirmasi tindakan ini.',
        ];
    }
}
