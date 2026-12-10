<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Rental;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Nomor invoice berurutan per bulan dengan format INV-RNM-YYYYMM-0001.
     * Pengecekan dilakukan berulang agar tidak pernah duplikat.
     */
    public function nextNumber(): string
    {
        $prefix = 'INV-RNM-'.now()->format('Ym').'-';
        $seq = Invoice::where('invoice_number', 'like', $prefix.'%')->count() + 1;

        do {
            $number = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (Invoice::where('invoice_number', $number)->exists());

        return $number;
    }

    /**
     * Terbitkan satu invoice untuk sekumpulan rental (satu booking batch).
     * Satu booking hanya boleh memiliki satu invoice.
     */
    public function issueForRentals(Collection $rentals, ?string $bookingCode = null): Invoice
    {
        $rentals = $rentals->filter()->values();

        abort_if($rentals->isEmpty(), 422, 'Tidak ada peminjaman untuk diterbitkan invoice.');

        if ($bookingCode) {
            $existing = Invoice::where('booking_code', $bookingCode)->first();

            if ($existing) {
                return $existing;
            }
        }

        $first = $rentals->first();
        $borrower = $first->borrower;

        $items = $rentals->map(function (Rental $rental) {
            $quantity = max(1, (int) $rental->quantity);
            $lineTotal = (float) $rental->rental_fee;

            return [
                'name' => $rental->product->name ?? 'Alat Rental',
                'duration' => $this->durationLabel($rental->duration_type),
                'price' => round($lineTotal / $quantity, 2),
                'qty' => $quantity,
                'subtotal' => $lineTotal,
            ];
        })->all();

        $subtotal = (float) $rentals->sum(fn (Rental $rental) => (float) $rental->rental_fee);

        return DB::transaction(function () use ($first, $borrower, $items, $subtotal, $bookingCode) {
            return Invoice::create([
                'invoice_number' => $this->nextNumber(),
                'borrower_id' => $borrower?->id ?? $first->borrower_id,
                'recipient_name' => $borrower?->name,
                'created_by' => auth()->id(),
                'rental_id' => $first->id,
                'booking_code' => $bookingCode,
                'items' => $items,
                'subtotal' => $subtotal,
                'discount' => 0,
                'total_amount' => $subtotal,
                'down_payment' => 0,
                'balance_due' => $subtotal,
                'payment_status' => 'unpaid',
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(2)->toDateString(),
                'notes' => $bookingCode
                    ? "Invoice otomatis dari booking {$bookingCode}."
                    : 'Invoice otomatis dari peminjaman yang disetujui.',
            ]);
        });
    }

    private function durationLabel(?string $durationType): string
    {
        return match ($durationType) {
            '12_jam' => '12 Jam',
            'custom' => 'Custom',
            default => '24 Jam',
        };
    }
}
