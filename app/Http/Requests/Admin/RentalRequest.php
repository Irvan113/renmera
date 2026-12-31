<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * SRS 6.1-i: peminjam terdaftar, tanggal wajib, selesai tidak mendahului mulai.
     */
    public function rules(): array
    {
        // Update jadwal yang sudah ada.
        if (($rental = $this->route('rental')) !== null) {
            // Booking yang sudah mulai tetap boleh memakai tanggal mulainya yang lama.
            $earliest = $rental->start_date->copy()->startOfDay()->min(today());

            return [
                'start_date' => ['required', 'date', 'after_or_equal:'.$earliest->toDateTimeString()],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'status' => ['required', Rule::in(['pending', 'active', 'completed', 'cancelled'])],
                'notes' => ['nullable', 'string', 'max:500'],
            ];
        }

        return [
            'borrower_id' => ['required', 'exists:borrowers,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'duration_type' => ['nullable', Rule::in(['24_jam', '12_jam', 'custom'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'borrower_id.required' => 'Peminjam wajib dipilih dari data peminjam yang sudah terdaftar.',
            'borrower_id.exists' => 'Peminjam belum terdaftar. Tambahkan data peminjam terlebih dahulu.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh lebih awal dari hari ini.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ];
    }
}
