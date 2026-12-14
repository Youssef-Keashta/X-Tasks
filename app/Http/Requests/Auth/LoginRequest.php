<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates login credentials and optional device naming from SRS and API > Login.
 */
class LoginRequest extends FormRequest
{
    /**
     * Allow the public login endpoint to validate credentials.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Return the accepted login fields from SRS and API > Login.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:180'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
