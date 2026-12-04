<?php

namespace App\Http\Requests\Admin;

use App\Support\AlamatNasabah;
use Illuminate\Foundation\Http\FormRequest;

class StoreNasabahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...AlamatNasabah::rules(),
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            ...AlamatNasabah::pesan(),
            'telepon.regex' => 'Nomor telepon hanya boleh memuat angka dan tanda +.',
            'password.regex' => 'Kata sandi harus minimal 8 karakter dan memuat huruf serta angka.',
        ];
    }
}
