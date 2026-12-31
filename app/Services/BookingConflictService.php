<?php

namespace App\Services;

use App\Exceptions\BookingConflictException;
use App\Models\BookingConflict;
use App\Models\Product;
use App\Models\Rental;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat booking yang bentrok agar ditangani manual oleh Superadmin
 * (SRS 6.1-i-6 & 6.2-i-3).
 */
class BookingConflictService
{
    public const REPORTED = ' Bentrok ini sudah dilaporkan ke Superadmin.';

    /**
     * Jalankan perubahan booking dalam transaksi. Bila bentrok, perubahannya
     * dibatalkan, bentroknya dilaporkan, lalu pesannya tampil di form.
     */
    public function transaction(Closure $callback): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (BookingConflictException $e) {
            throw ValidationException::withMessages([
                $e->field => $e->getMessage().$this->reportRental($e->source, $e->rental, $e->start, $e->end),
            ]);
        }
    }

    /**
     * Laporkan bentrok pada booking yang sudah ada.
     *
     * @return string Keterangan untuk pesan ke admin, kosong bila tidak dilaporkan
     */
    public function reportRental(string $source, Rental $rental, $start, $end): string
    {
        return $this->report($source, [
            'rental_id' => $rental->id,
            'borrower_id' => $rental->borrower_id,
            'borrower_name' => $rental->borrower->name ?? '-',
            'borrower_whatsapp' => $rental->borrower->whatsapp_number ?? null,
        ], [$rental->product_id => max(1, (int) $rental->quantity)], $start, $end);
    }

    /**
     * @param  array  $borrower  Kolom peminjam pada tabel booking_conflicts
     * @param  array<int, int>  $quantities  Jumlah unit yang diminta per ID alat
     * @return string Keterangan untuk pesan ke admin, kosong bila tidak dilaporkan
     */
    public function report(string $source, array $borrower, array $quantities, $start, $end): string
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);

        $items = $this->conflictingItems($quantities, $start, $end, $borrower['rental_id'] ?? null);

        // Permintaan yang melebihi stok tanpa ada booking lain bukan bentrok.
        if ($items === []) {
            return '';
        }

        // Kegagalan mencatat laporan tidak boleh menutupi pesan stok ke admin.
        return rescue(function () use ($source, $borrower, $items, $start, $end) {
            $productIds = array_column($items, 'product_id');

            // Form yang dikirim ulang memperbarui laporan yang masih terbuka.
            $conflict = BookingConflict::open()
                ->where('source', $source)
                ->where('rental_id', $borrower['rental_id'] ?? null)
                ->where('borrower_name', $borrower['borrower_name'])
                ->where('borrower_whatsapp', $borrower['borrower_whatsapp'])
                ->where('start_date', $start)
                ->where('end_date', $end)
                ->get()
                ->first(fn ($open) => array_column($open->items, 'product_id') === $productIds)
                ?? new BookingConflict();

            $conflict->fill([
                ...$borrower,
                'source' => $source,
                'start_date' => $start,
                'end_date' => $end,
                'items' => $items,
                'status' => 'baru',
                'reported_by' => auth()->id(),
            ])->save();

            return self::REPORTED;
        }, '');
    }

    private function conflictingItems(array $quantities, Carbon $start, Carbon $end, ?int $exceptRentalId): array
    {
        ksort($quantities);
        $products = Product::whereIn('id', array_keys($quantities))->get()->keyBy('id');
        $items = [];

        foreach ($quantities as $productId => $quantity) {
            $rentals = Rental::with('borrower')
                ->where('product_id', $productId)
                ->when($exceptRentalId, fn ($q) => $q->whereKeyNot($exceptRentalId))
                ->occupying($start, $end)
                ->orderBy('start_date')
                ->get();

            $available = max(0, $products[$productId]->total_stock - Rental::peakUnits($rentals, $start));

            if ($rentals->isEmpty() || $quantity <= $available) {
                continue;
            }

            $items[] = [
                'product_id' => $productId,
                'product_name' => $products[$productId]->name,
                'requested' => $quantity,
                'available' => $available,
                'clashes' => $rentals->map(fn (Rental $rental) => [
                    'rental_id' => $rental->id,
                    'booking_code' => $rental->booking_code,
                    'borrower_name' => $rental->borrower->name ?? '-',
                    'quantity' => (int) $rental->quantity,
                    'start_date' => $rental->start_date->toIso8601String(),
                    'end_date' => $rental->end_date->toIso8601String(),
                ])->all(),
            ];
        }

        return $items;
    }
}
