<?php

namespace App\Http\Requests\Nasabah;

use App\Rules\DecimalValue;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;

class StorePenarikanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $throttleKey = 'tarik_dana|'.auth()->id();
        if (RateLimiter::tooManyAttempts($throttleKey, 30)) {
            throw new HttpResponseException(back()->with('error', 'Terlalu banyak pengajuan penarikan. Coba lagi sebentar.'));
        }

        RateLimiter::hit($throttleKey, 60);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nominal' => ['required', 'gt:0', new DecimalValue('999999999999.99', 2, true)],
            'metode' => ['required', 'in:tunai,transfer'],
            'nama_bank' => ['required_if:metode,transfer', 'nullable', 'string', 'max:100'],
            'nomor_rekening' => ['required_if:metode,transfer', 'nullable', 'string', 'max:50', 'regex:/^\d+$/'],
            'nama_pemilik' => ['required_if:metode,transfer', 'nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nominal.gt' => 'Jumlah penarikan harus lebih dari 0.',
            'nominal.decimal_value' => 'Jumlah penarikan harus berupa angka bulat dan tidak melebihi Rp 999.999.999.999,99.',
            'metode.in' => 'Pilih cara menerima dana: tunai atau transfer.',
            'nama_bank.required_if' => 'Isi nama bank atau e-wallet tujuan transfer.',
            'nomor_rekening.required_if' => 'Isi nomor rekening atau nomor e-wallet tujuan transfer.',
            'nomor_rekening.regex' => 'Nomor rekening atau nomor HP e-wallet hanya boleh berisi angka.',
            'nama_pemilik.required_if' => 'Isi nama pemilik rekening atau akun e-wallet.',
        ];
    }
}
