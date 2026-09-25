<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isPlatformAdmin();
    }

    public function rules(): array
    {
        return [
            // Data organisasi (tenant)
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('organizations', 'code'),
            ],
            'tax_id' => ['nullable', 'string', 'max:100'],

            // Data superadmin pertama
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')],
            'admin_password' => ['nullable', Password::min(8)],
            'admin_pin' => ['nullable', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Kode organisasi hanya boleh huruf kapital dan angka (contoh: GEN).',
            'code.unique' => 'Kode organisasi sudah dipakai.',
            'admin_email.unique' => 'Email sudah terdaftar sebagai pengguna.',
            'admin_pin.digits' => 'PIN harus tepat 6 digit angka.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama organisasi',
            'code' => 'kode organisasi',
            'admin_name' => 'nama superadmin',
            'admin_email' => 'email superadmin',
            'admin_username' => 'username superadmin',
            'admin_password' => 'password superadmin',
            'admin_pin' => 'PIN superadmin',
        ];
    }
}
