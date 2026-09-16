<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifySupervisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pin' => ['required', 'string', 'size:6'],
            'action_type' => ['nullable', 'string'], // e.g. VOID_ORDER, REFUND, MANUAL_DISCOUNT
            'outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'pin.required' => 'PIN supervisor wajib diisi.',
            'pin.size' => 'PIN supervisor harus 6 digit.',
        ];
    }
}
