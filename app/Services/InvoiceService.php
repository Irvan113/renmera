<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Promotion;
use App\Models\Rental;
use App\Models\ShopSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    /**
     * Nomor invoice berurutan per bulan dengan format INV-RNM-YYYYMM-0001.
     * Nomor terakhir disimpan, jadi nomor invoice yang dihapus tidak dipakai lagi.
     * Panggil di dalam DB::transaction().
     */
    public function nextNumber(): string
    {
        $prefix = 'INV-RNM-'.now()->format('Ym').'-';
        $counterKey = 'invoice_last_'.now()->format('Ym');

        $lastIssued = (int) ShopSetting::where('key', $counterKey)->lockForUpdate()->value('value');
        $highest = (int) Invoice::where('invoice_number', 'like', $prefix.'%')
            ->pluck('invoice_number')
            ->map(fn (string $number) => (int) substr($number, strlen($prefix)))
            ->max();

        $next = max($lastIssued, $highest) + 1;
        ShopSetting::set($counterKey, (string) $next);

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Terbitkan satu invoice untuk sekumpulan rental (satu booking batch).
     * Satu booking hanya boleh memiliki satu invoice.
     */
    public function issueForRentals(Collection $rentals, ?string $bookingCode = null): Invoice
    {
        $rentals = $rentals->filter()->values();

        abort_if($rentals->isEmpty(), 422, 'Tidak ada peminjaman untuk diterbitkan invoice.');

        $existing = $this->findForRental($rentals->first());

        if ($existing) {
            return $existing;
        }

        $first = $rentals->first();
        $borrower = $first->borrower;

        $items = $rentals->map(fn (Rental $rental) => $this->rentalLine($rental))->all();

        $subtotal = (float) $rentals->sum(fn (Rental $rental) => (float) $rental->rental_fee);
        $discount = $this->promoDiscount($rentals)['amount'];
        $total = $subtotal - $discount;

        return DB::transaction(function () use ($first, $borrower, $items, $subtotal, $discount, $total, $bookingCode) {
            return Invoice::create([
                'invoice_number' => $this->nextNumber(),
                'borrower_id' => $borrower?->id ?? $first->borrower_id,
                'recipient_name' => $borrower?->name,
                'created_by' => auth()->id(),
                'rental_id' => $first->id,
                'booking_code' => $bookingCode,
                'items' => $items,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $total,
                'down_payment' => 0,
                'balance_due' => $total,
                'payment_status' => 'unpaid',
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(2)->toDateString(),
                'notes' => $bookingCode
                    ? "Invoice otomatis dari booking {$bookingCode}."
                    : 'Invoice otomatis dari peminjaman yang disetujui.',
            ]);
        });
    }

    /**
     * Invoice milik booking dari sebuah peminjaman. Satu booking bisa berisi
     * beberapa alat, jadi invoice alat lain pada booking yang sama ikut dicari.
     */
    public function findForRental(Rental $rental): ?Invoice
    {
        $rentalIds = $rental->booking_code
            ? Rental::where('booking_code', $rental->booking_code)->pluck('id')
            : collect([$rental->id]);

        return Invoice::where(function ($q) use ($rental, $rentalIds) {
            $q->whereIn('rental_id', $rentalIds);

            if ($rental->booking_code) {
                $q->orWhere('booking_code', $rental->booking_code);
            }
        })->orderBy('id')->first();
    }

    /**
     * Semua peminjaman yang ditagih dalam satu invoice: seluruh alat pada booking
     * yang sama, kecuali yang dibatalkan.
     */
    public function rentalsToBill(Rental $rental): Collection
    {
        if (! $rental->booking_code) {
            return collect([$rental]);
        }

        return Rental::with(['borrower', 'product'])
            ->where('booking_code', $rental->booking_code)
            ->whereIn('status', ['active', 'completed'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Diskon promosi yang sedang berlaku, dikonversi ke nominal (SRS 6.1-e-4).
     * Satu alat hanya mendapat satu promo (SRS 6.1-d-8); bila ada beberapa yang
     * berlaku, dipakai yang persennya paling besar.
     *
     * @return array{amount: float, label: string}
     */
    public function promoDiscount(Collection $rentals): array
    {
        $promotions = Promotion::currentlyActive()->orderByDesc('discount_percentage')->orderBy('id')->get();
        $amount = 0.0;
        $labels = [];

        foreach ($rentals as $rental) {
            $promotion = $promotions->first(fn (Promotion $promo) => $promo->appliesTo($rental->product_id));

            if (! $promotion) {
                continue;
            }

            $percent = (float) $promotion->discount_percentage;
            $amount += self::discountAmount('percent', $percent, (float) $rental->rental_fee);
            $labels[$promotion->id] = $promotion->title.' ('.str_replace('.', ',', (string) $percent).'%)';
        }

        return ['amount' => $amount, 'label' => implode(', ', $labels)];
    }

    /**
     * SRS 6.1-k-5: diskon persen maupun nominal selalu disimpan sebagai nominal.
     */
    public static function discountAmount(?string $type, float $value, float $subtotal): float
    {
        return $type === 'percent'
            ? min($subtotal, round($subtotal * $value / 100))
            : $value;
    }

    /**
     * Uang muka dan sisa tagihan yang sesuai dengan status pembayaran.
     *
     * @return array{down_payment: float, balance_due: float, payment_status: string}
     */
    public function paymentFields(string $status, float $downPayment, float $total): array
    {
        if ($status === 'unpaid' && $downPayment > 0) {
            throw ValidationException::withMessages([
                'payment_status' => 'Uang muka sudah diisi. Pilih status Uang Muka, atau kosongkan uang mukanya.',
            ]);
        }

        if ($status === 'down_payment' && ($downPayment <= 0 || $downPayment >= $total)) {
            throw ValidationException::withMessages([
                'down_payment' => 'Uang muka harus lebih dari 0 dan kurang dari total tagihan. Jika sudah dibayar penuh, pilih status Lunas.',
            ]);
        }

        if ($downPayment > $total) {
            throw ValidationException::withMessages([
                'down_payment' => 'Uang muka tidak boleh melebihi total tagihan.',
            ]);
        }

        return [
            'down_payment' => $downPayment,
            'balance_due' => $status === 'paid' ? 0 : $total - $downPayment,
            'payment_status' => $status,
        ];
    }

    /**
     * Baris invoice untuk satu peminjaman.
     */
    public function rentalLine(Rental $rental): array
    {
        $quantity = max(1, (int) $rental->quantity);
        $lineTotal = (float) $rental->rental_fee;

        return [
            'name' => $rental->product->name ?? 'Alat Rental',
            'duration' => $this->durationLabel($rental),
            'price' => round($lineTotal / $quantity, 2),
            'qty' => $quantity,
            'subtotal' => $lineTotal,
        ];
    }

    /**
     * Tambahkan satu baris tagihan ke invoice yang sudah terbit. Pembayaran yang
     * sudah masuk tetap dihitung: invoice Lunas menjadi DP sebesar total lama.
     * $lineDiscount adalah diskon promosi untuk baris baru tersebut.
     */
    public function addLine(Invoice $invoice, array $line, float $lineDiscount = 0): Invoice
    {
        $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

        $paid = $invoice->payment_status === 'paid'
            ? (float) $invoice->total_amount
            : (float) $invoice->down_payment;

        $subtotal = (float) $invoice->subtotal + (float) $line['subtotal'];
        $discount = (float) $invoice->discount + $lineDiscount;
        $total = max(0, $subtotal - $discount);
        $balance = max(0, $total - $paid);

        $status = $invoice->payment_status;

        if ($status === 'paid' && $balance > 0) {
            $status = $paid > 0 ? 'down_payment' : 'unpaid';
        }

        $invoice->update([
            'items' => [...($invoice->items ?? []), $line],
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total_amount' => $total,
            'down_payment' => $paid,
            'balance_due' => $balance,
            'payment_status' => $status,
        ]);

        return $invoice;
    }

    /**
     * Tambahkan selisih harga karena alat pada booking diganti. Barang lama tetap
     * tercatat. Bila uang yang sudah masuk melebihi total baru, invoice menjadi
     * Lunas dan kelebihannya ditulis di catatan invoice.
     *
     * @return float Kelebihan bayar yang perlu dikembalikan
     */
    public function adjustForGearChange(Invoice $invoice, array $line): float
    {
        $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

        $paid = $invoice->payment_status === 'paid'
            ? (float) $invoice->total_amount
            : (float) $invoice->down_payment;

        $invoice = $this->addLine($invoice, $line);

        // Diskon tidak boleh melebihi subtotal yang turun.
        $discount = min((float) $invoice->discount, (float) $invoice->subtotal);
        $total = (float) $invoice->subtotal - $discount;
        $overpaid = max(0, $paid - $total);
        $changes = ['discount' => $discount, 'total_amount' => $total];

        if ($paid > 0 && $paid >= $total) {
            $changes += ['down_payment' => $total, 'balance_due' => 0, 'payment_status' => 'paid'];
        }

        if ($overpaid > 0) {
            $changes['notes'] = trim($invoice->notes.' Kelebihan bayar karena ganti alat: Rp '.number_format($overpaid, 0, ',', '.').'.');
        }

        $invoice->update($changes);

        return $overpaid;
    }

    /**
     * Harga pada invoice sudah mencakup seluruh hari sewa, jadi jumlah harinya
     * ditulis bersama durasinya.
     */
    private function durationLabel(Rental $rental): string
    {
        $label = match ($rental->duration_type) {
            '12_jam' => '12 Jam',
            'custom' => 'Custom',
            default => '24 Jam',
        };

        $days = Rental::rentalDays($rental->start_date, $rental->end_date);

        return $days > 1 ? "{$days} Hari ({$label})" : $label;
    }
}
