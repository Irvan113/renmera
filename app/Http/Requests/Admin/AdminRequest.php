<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminRequest extends FormRequest
{
    /** Batas maksimal akun admin (SRS 6.1-c-4). */
    public const MAX_ADMINS = 3;

    public function authorize(): bool
    {
        return $this->user()?->role === 'superadmin';
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user instanceof User ? $user->id : null;

        $passwordRules = $userId
            ? ['nullable', 'string', Password::min(8)->mixedCase()->numbers()->symbols()]
            : ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()];

        return [
            // SRS 6.1-c-1: nama hanya huruf dan spasi.
            'name' => ['required', 'string', 'regex:/^[\pL ]+$/u', 'max:50'],
            'username' => [
                'required', 'string',
                ...ValidationRules::USERNAME,
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'email' => [
                'required', 'email', 'max:100',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => $passwordRules,
            // Role tidak diterima dari form: selalu dipaksa menjadi "admin".
            'role' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return array_merge(
            ValidationRules::usernameMessage(),
            ValidationRules::passwordMessage(),
            [
                'name.required' => 'Nama wajib diisi.',
                'username.required' => 'Username wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.',
                'name.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
                'name.max' => 'Nama maksimal 50 karakter.',
                'username.unique' => 'Username sudah dipakai, silakan pilih yang lain.',
                'email.unique' => 'Email sudah dipakai, silakan pilih yang lain.',
            ]
        );
    }

    /**
     * Pastikan jumlah akun admin tidak melebihi batas saat menambah akun baru.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->route('user')) {
                return;
            }

            $adminCount = User::where('role', 'admin')->count();

            if ($adminCount >= self::MAX_ADMINS) {
                $validator->errors()->add(
                    'username',
                    'Jumlah akun admin sudah mencapai batas maksimal '.self::MAX_ADMINS.' akun.'
                );
            }
        });
    }
}
