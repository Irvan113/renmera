<?php

namespace App\Http\Requests\Admin;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class ShopInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'superadmin';
    }

    /**
     * Rapikan nomor telepon sebelum divalidasi agar admin bebas menulis
     * "+62 812-3456-7890", "0812 3456 7890", dsb.
     */
    protected function prepareForValidation(): void
    {
        $normalize = function ($value) {
            if ($value === null || $value === '') {
                return $value;
            }

            $digits = preg_replace('/\D+/', '', (string) $value);

            if ($digits === '') {
                return null;
            }

            // 0812... -> 62812...
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            }

            return $digits;
        };

        $this->merge([
            'whatsapp_number' => $normalize($this->input('whatsapp_number')),
            // Nomor telepon hanya untuk tampilan, jadi format asli dipertahankan.
            // Instagram tanpa tanda @ (SRS 6.1-f-4).
            'instagram_account' => ltrim((string) $this->input('instagram_account'), '@') ?: null,
        ]);
    }

    /**
     * SRS 6.1-f-4 & 6.1-f-5: nomor WA sesuai ketentuan, Instagram maks 30
     * karakter tanpa @, syarat & ketentuan maks 2.000 karakter.
     */
    public function rules(): array
    {
        return [
            'shop_name' => ['required', 'string', 'max:100'],
            'contact_person' => ['required', 'string', 'max:100'],
            'whatsapp_number' => ['required', 'string', ...ValidationRules::WHATSAPP],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'instagram_account' => ['nullable', 'string', ...ValidationRules::INSTAGRAM],
            'address' => ['required', 'string', 'max:500'],
            'operational_hours' => ['required', 'string', 'max:150'],
            'shop_description' => ['nullable', 'string', 'max:500'],
            'invoice_terms' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return array_merge(ValidationRules::whatsappMessage(), [
            'instagram_account.regex' => 'Akun Instagram hanya boleh huruf, angka, titik, dan garis bawah (maks 30, tanpa @).',
            'invoice_terms.max' => 'Syarat dan ketentuan maksimal 2.000 karakter.',
        ]);
    }
}
