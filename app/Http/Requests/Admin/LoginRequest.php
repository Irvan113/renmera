<?php

namespace App\Http\Requests\Admin;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * SRS 6.2-b-1 & 6.2-b-2.
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', ...ValidationRules::USERNAME],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ValidationRules::usernameMessage();
    }
}
