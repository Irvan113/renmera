<?php

namespace App\Http\Requests\Admin;

use App\Services\InvoiceService;
use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * Subtotal dan total selalu dihitung ulang dari daftar barang, bukan
     * diambil dari kiriman browser.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (! is_array($items)) {
            return;
        }

        $subtotal = 0;

        foreach ($items as $index => $item) {
            if (! is_array($item) || ! is_numeric($item['price'] ?? null) || ! is_numeric($item['qty'] ?? null)) {
                continue;
            }

            $items[$index]['subtotal'] = round((float) $item['price'] * (int) $item['qty'], 2);
            $subtotal += $items[$index]['subtotal'];
        }

        $discount = is_numeric($this->input('discount')) ? (float) $this->input('discount') : 0;

        // Diskon persen dikonversi ke nominal di server (SRS 6.1-k-5).
        if ($this->input('discount_type') === 'percent') {
            $percent = is_numeric($this->input('discount_value')) ? (float) $this->input('discount_value') : 0;
            $discount = InvoiceService::discountAmount('percent', $percent, $subtotal);
            $this->merge(['discount' => $discount]);
        }

        $this->merge([
            'items' => $items,
            'subtotal' => round($subtotal, 2),
            'total_amount' => max(0, round($subtotal - $discount, 2)),
        ]);
    }

    /**
     * SRS 6.1-k: penerima maks 50 karakter, diskon 0-100% atau nominal
     * tidak melebihi subtotal, total tidak kurang dari 0.
     */
    public function rules(): array
    {
        return [
            'borrower_id' => ['required', 'exists:borrowers,id'],
            'rental_id' => ['required', 'exists:rentals,id'],
            'recipient_name' => ['required', 'string', ...ValidationRules::PERSON_NAME],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.duration' => ['nullable', 'string', 'max:50'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.subtotal' => ['required', 'numeric', 'min:0'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['percent', 'nominal'])],
            'discount_value' => ['exclude_unless:discount_type,percent', 'nullable', 'numeric', 'between:0,100'],
            'discount' => ['nullable', 'numeric', 'min:0', 'lte:subtotal'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['required', Rule::in(['unpaid', 'down_payment', 'paid'])],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Invoice wajib memiliki minimal 1 item.',
            'items.min' => 'Invoice wajib memiliki minimal 1 item.',
            'discount_value.between' => 'Diskon persen harus antara 0 dan 100.',
            'discount_value.numeric' => 'Diskon harus berupa angka.',
            'discount.lte' => 'Diskon tidak boleh melebihi subtotal.',
            'items.*.name.required' => 'Nama alat pada setiap baris wajib diisi.',
            'items.*.price.required' => 'Harga satuan pada setiap baris wajib diisi.',
            'items.*.price.min' => 'Harga satuan tidak boleh kurang dari 0.',
            'items.*.qty.required' => 'Jumlah pada setiap baris wajib diisi.',
            'items.*.qty.integer' => 'Jumlah item harus berupa angka bulat.',
            'items.*.qty.min' => 'Jumlah item minimal 1.',
            'rental_id.required' => 'Booking wajib dipilih.',
            'rental_id.exists' => 'Booking yang dipilih tidak ditemukan.',
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_name.max' => 'Nama penerima maksimal 50 karakter.',
            'recipient_name.regex' => 'Nama penerima hanya boleh berisi huruf dan spasi.',
            'borrower_id.required' => 'Peminjam wajib dipilih.',
            'due_date.after_or_equal' => 'Jatuh tempo tidak boleh lebih awal dari tanggal invoice.',
            'items.*.duration.max' => 'Durasi maksimal 50 karakter.',
            'discount.min' => 'Diskon tidak boleh kurang dari 0.',
            'down_payment.min' => 'Uang muka tidak boleh kurang dari 0.',
            'notes.max' => 'Catatan maksimal 1.000 karakter.',
            'items.*.qty.max' => 'Jumlah item maksimal 99.',
        ];
    }
}
