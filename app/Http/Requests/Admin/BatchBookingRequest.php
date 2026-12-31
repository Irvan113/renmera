<?php

namespace App\Http\Requests\Admin;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * Booking batch: peminjam lama atau peminjam baru (otomatis masuk Data Peminjam),
     * beberapa alat sekaligus, tanggal sewa, dan catatan.
     */
    public function rules(): array
    {
        $isNew = $this->input('borrower_mode') === 'new';

        return [
            'borrower_mode' => ['required', Rule::in(['existing', 'new'])],
            'borrower_id' => ['required_if:borrower_mode,existing', 'nullable', 'exists:borrowers,id'],

            'name' => [$isNew ? 'required' : 'nullable', 'string', 'regex:/^[\pL\s.\'-]+$/u', 'max:50'],
            'whatsapp_number' => [$isNew ? 'required' : 'nullable', 'string', ...ValidationRules::WHATSAPP],
            'email' => [$isNew ? 'required' : 'nullable', 'email', 'max:100'],
            'address' => [$isNew ? 'required' : 'nullable', 'string', 'max:255'],
            'selfie' => [$isNew ? 'required' : 'nullable', ...ValidationRules::IMAGE],
            'ktp' => [$isNew ? 'required' : 'nullable', ...ValidationRules::IMAGE],

            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'duration_type' => ['required', Rule::in(['24_jam', '12_jam'])],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('is_available', true)],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],

            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return array_merge(ValidationRules::whatsappMessage(), [
            'borrower_id.required_if' => 'Pilih peminjam dari Data Peminjam atau isi data peminjam baru.',
            'name.required' => 'Nama peminjam baru wajib diisi.',
            'name.regex' => 'Nama peminjam hanya boleh berisi huruf dan spasi.',
            'name.max' => 'Nama peminjam maksimal 50 karakter.',
            'whatsapp_number.required' => 'Nomor WhatsApp peminjam baru wajib diisi.',
            'email.required' => 'Email peminjam baru wajib diisi.',
            'address.required' => 'Alamat peminjam baru wajib diisi.',
            'selfie.required' => 'Foto selfie peminjam baru wajib diunggah.',
            'selfie.uploaded' => 'Foto selfie gagal diunggah. Coba gunakan berkas yang lebih kecil.',
            'selfie.image' => 'Foto selfie harus berupa gambar.',
            'selfie.mimes' => 'Foto selfie harus berformat .jpg, .jpeg, atau .png.',
            'selfie.max' => 'Ukuran foto selfie maksimal 5 MB.',
            'ktp.required' => 'Foto KTP peminjam baru wajib diunggah.',
            'ktp.uploaded' => 'Foto KTP gagal diunggah. Coba gunakan berkas yang lebih kecil.',
            'ktp.image' => 'Foto KTP harus berupa gambar.',
            'ktp.mimes' => 'Foto KTP harus berformat .jpg, .jpeg, atau .png.',
            'ktp.max' => 'Ukuran foto KTP maksimal 5 MB.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh lebih awal dari hari ini.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'items.required' => 'Tambahkan minimal satu alat untuk booking ini.',
            'items.*.product_id.required' => 'Pilih alat untuk setiap baris booking.',
            'items.*.product_id.exists' => 'Alat ini tidak ditemukan atau sedang nonaktif, jadi tidak bisa dibooking.',
            'items.*.product_id.distinct' => 'Alat yang sama tidak boleh dipilih dua kali. Ubah jumlah (qty) pada baris tersebut.',
            'items.*.qty.required' => 'Jumlah unit wajib diisi.',
            'items.*.qty.min' => 'Jumlah unit minimal 1.',
        ]);
    }
}
