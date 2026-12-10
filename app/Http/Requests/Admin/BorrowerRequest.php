<?php

namespace App\Http\Requests\Admin;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class BorrowerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * SRS 6.1-g: nama maks 50, WA 08/62 (10-15 digit), alamat maks 255,
     * email maks 100, selfie & KTP wajib dengan format/ukuran sesuai ketentuan.
     */
    public function rules(): array
    {
        $isUpdate = $this->route('borrower') !== null;

        $selfie = $isUpdate
            ? ['nullable', ...ValidationRules::IMAGE]
            : ['required_without:selfie_url', ...ValidationRules::IMAGE];

        $ktp = $isUpdate
            ? ['nullable', ...ValidationRules::IMAGE]
            : ['required_without:ktp_url', ...ValidationRules::IMAGE];

        return [
            'name' => ['required', 'string', 'regex:/^[\pL\s.\'-]+$/u', 'max:50'],
            'whatsapp_number' => ['required', 'string', ...ValidationRules::WHATSAPP],
            'email' => ['required', 'email', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'selfie' => $selfie,
            'selfie_url' => ['nullable', 'string'],
            'ktp' => $ktp,
            'ktp_url' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return array_merge(ValidationRules::whatsappMessage(), [
            'name.regex' => 'Nama peminjam hanya boleh berisi huruf dan spasi.',
            'name.max' => 'Nama peminjam maksimal 50 karakter.',
            'address.max' => 'Alamat maksimal 255 karakter.',
            'email.max' => 'Email maksimal 100 karakter.',
            'selfie.required_without' => 'Foto selfie peminjam wajib diisi.',
            'ktp.required_without' => 'Foto KTP asli peminjam wajib diisi.',
            'selfie.mimes' => 'Foto selfie harus berformat .jpg, .jpeg, atau .png.',
            'ktp.mimes' => 'Foto KTP harus berformat .jpg, .jpeg, atau .png.',
            'selfie.max' => 'Ukuran foto selfie maksimal 5 MB.',
            'ktp.max' => 'Ukuran foto KTP maksimal 5 MB.',
        ]);
    }
}
