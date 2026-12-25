<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Aturan validasi bersama yang mengacu pada SRS Bab 6.1 (Ketentuan Data).
 */
class ValidationRules
{
    /** Foto: hanya jpg/jpeg/png, maksimal 5 MB (SRS 6.1-a-6). */
    public const IMAGE = ['image', 'mimes:jpg,jpeg,png', 'max:5120'];

    /** Nomor WhatsApp: diawali 08 atau 62, panjang 10-15 digit (SRS 6.1-a-8). */
    public const WHATSAPP = ['regex:/^(08|62)[0-9]{8,13}$/'];

    /** Username: huruf kecil & angka, 5-20 karakter (SRS 6.1-b-1). */
    public const USERNAME = ['regex:/^[a-z0-9]{5,20}$/'];

    /** Instagram: huruf, angka, titik, garis bawah, maks 30, tanpa @ (SRS 6.1-f-4). */
    public const INSTAGRAM = ['regex:/^[A-Za-z0-9._]{1,30}$/'];

    /** Kata kunci pencarian maksimal 50 karakter (SRS 6.1-d-7). */
    public const SEARCH = ['nullable', 'string', 'max:50'];

    /** Nama orang: huruf dan spasi, termasuk titik, petik, dan tanda hubung seperti M. Nur'aini (SRS 6.1-h, 6.1-k-3). */
    public const PERSON_NAME = ['regex:/^[\pL\s.\'-]+$/u', 'max:50'];

    /** Nama peralatan: huruf, angka, spasi, tanda hubung, maks 50 (SRS 6.1-d-1). */
    public const GEAR_NAME = ['regex:/^[\pL\pN\s\-().\/+&,\']+$/u', 'max:50'];

    /** Batas kolom harga di database: decimal(12,2). */
    public const MAX_PRICE = 'max:9999999999';

    public const MAX_PRICE_MESSAGE = 'Harga maksimal Rp 9.999.999.999.';

    /** Link tujuan: halaman di situs ini (diawali /) atau alamat http(s). */
    public const LINK = ['string', 'max:255', 'regex:#^(/|https?://)#i'];

    /**
     * Periksa kata kunci pencarian. Bila tidak sah, halaman yang sama dibuka
     * lagi tanpa kata kunci itu. Halaman sebelumnya tidak dipakai karena bisa
     * berupa alamat foto yang baru dimuat.
     */
    public static function validateSearch(Request $request, array $rules = [], array $messages = []): void
    {
        $rules += ['search' => self::SEARCH];

        try {
            $request->validate($rules, $messages);
        } catch (ValidationException $e) {
            throw $e->redirectTo($request->fullUrlWithoutQuery(array_keys($rules)));
        }
    }

    public static function whatsappMessage(): array
    {
        return [
            'whatsapp_number.regex' => 'Nomor WhatsApp harus diawali 08 atau 62 dan terdiri dari 10-15 digit angka.',
            'phone_number.regex' => 'Nomor telepon harus diawali 08 atau 62 dan terdiri dari 10-15 digit angka.',
        ];
    }

    public static function usernameMessage(): array
    {
        return [
            'username.regex' => 'Username hanya boleh huruf kecil dan angka, tanpa spasi, dengan panjang 5-20 karakter.',
        ];
    }

    public static function passwordMessage(): array
    {
        return [
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus memuat huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus memuat angka.',
            'password.symbols' => 'Password harus memuat karakter khusus.',
        ];
    }
}
