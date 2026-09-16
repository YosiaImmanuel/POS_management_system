<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class PosLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_uid' => ['required', 'string'],
            'pin' => ['required', 'string', 'size:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'device_uid.required' => 'Device UID wajib disertakan.',
            'pin.required' => 'PIN kasir wajib diisi.',
            'pin.size' => 'PIN kasir harus 6 digit.',
        ];
    }
}
