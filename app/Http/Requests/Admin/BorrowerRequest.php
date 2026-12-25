<?php

namespace App\Http\Requests\Admin;

use App\Models\Borrower;
use App\Support\MediaFile;
use App\Support\ValidationRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;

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
            'whatsapp_number' => ['required', 'string', ...ValidationRules::WHATSAPP, $this->uniqueWhatsappRule()],
            'email' => ['required', 'email', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'selfie' => $selfie,
            'selfie_url' => ['nullable', 'string', $this->photoPathRule('selfie_path')],
            'ktp' => $ktp,
            'ktp_url' => ['nullable', 'string', $this->photoPathRule('ktp_path')],
        ];
    }

    /**
     * Satu nomor WhatsApp hanya untuk satu peminjam. Nomor yang tidak diubah
     * tetap diterima, supaya data lama yang terlanjur dobel masih bisa diedit.
     */
    private function uniqueWhatsappRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $borrower = $this->route('borrower');

            if ($borrower && $value === $borrower->whatsapp_number) {
                return;
            }

            $owner = Borrower::sameWhatsapp((string) $value)
                ->when($borrower, fn ($q) => $q->whereKeyNot($borrower->getKey()))
                ->first();

            if ($owner) {
                $fail("Nomor WhatsApp ini sudah dipakai peminjam '{$owner->name}'.");
            }
        };
    }

    /**
     * Foto lewat teks hanya boleh berupa nilai yang sudah tersimpan, URL gambar,
     * atau berkas di folder peminjam yang belum dipakai peminjam lain.
     */
    private function photoPathRule(string $column): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($column) {
            $borrower = $this->route('borrower');

            if ($borrower && $value === $borrower->getRawOriginal($column)) {
                return;
            }

            $value = trim((string) $value);
            $resolved = MediaFile::resolve($value);

            if ($resolved === null) {
                if (! preg_match('#^https?://#i', $value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
                    $fail('Isi dengan URL gambar (https://...) atau path /storage/borrowers/..., atau unggah fotonya.');
                }

                return;
            }

            [$disk, $path] = $resolved;

            if (! MediaFile::isInside($path, 'borrowers') || ! Storage::disk($disk)->exists($path)) {
                $fail('Berkas foto tidak ditemukan di folder peminjam. Unggah fotonya atau isi URL gambar.');

                return;
            }

            $usedByOther = Borrower::when($borrower, fn ($q) => $q->whereKeyNot($borrower->getKey()))
                ->where(fn ($q) => $q
                    ->where('selfie_path', 'like', '%'.$path)
                    ->orWhere('ktp_path', 'like', '%'.$path))
                ->exists();

            if ($usedByOther) {
                $fail('Berkas foto ini sudah dipakai peminjam lain.');
            }
        };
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
            'selfie.image' => 'Foto selfie harus berupa gambar.',
            'ktp.image' => 'Foto KTP harus berupa gambar.',
            'selfie.uploaded' => 'Foto selfie gagal diunggah. Coba gunakan berkas yang lebih kecil.',
            'ktp.uploaded' => 'Foto KTP gagal diunggah. Coba gunakan berkas yang lebih kecil.',
            'email.email' => 'Format email tidak valid.',
            'selfie.mimes' => 'Foto selfie harus berformat .jpg, .jpeg, atau .png.',
            'ktp.mimes' => 'Foto KTP harus berformat .jpg, .jpeg, atau .png.',
            'selfie.max' => 'Ukuran foto selfie maksimal 5 MB.',
            'ktp.max' => 'Ukuran foto KTP maksimal 5 MB.',
        ]);
    }
}
