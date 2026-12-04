<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyNasabahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', 'in:setujui,tolak'],
            'alasan' => ['nullable', 'string', 'max:255', 'required_if:aksi,tolak'],
        ];
    }
}
