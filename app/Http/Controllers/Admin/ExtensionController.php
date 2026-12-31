<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Extension;
use App\Models\Rental;
use App\Services\BookingConflictService;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExtensionController extends Controller
{
    /** Aturan toko: berlaku untuk Admin maupun Superadmin. */
    private const LATE_MESSAGE = 'Peminjam ini sudah terlambat mengembalikan alat, jadi peminjamannya tidak bisa diperpanjang.';

    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly BookingConflictService $conflictService,
    ) {
    }

    /**
     * Ajukan perpanjangan peminjaman.
     * SRS 6.1-j & 6.2-j: hanya untuk peminjaman berjalan, tanggal baru harus
     * lebih akhir, dan diajukan paling lambat H-1 sebelum tanggal selesai lama.
     */
    public function store(Request $request, Rental $rental): RedirectResponse
    {
        $validated = $request->validate([
            'new_end_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'new_end_date.required' => 'Tanggal selesai baru wajib diisi.',
        ]);

        if ($rental->status !== 'active') {
            return back()->with('error', 'Perpanjangan hanya dapat diajukan pada peminjaman yang sedang berjalan.');
        }

        if ($rental->isLate()) {
            return back()->with('error', self::LATE_MESSAGE);
        }

        $oldEnd = $rental->end_date;
        $newEnd = \Carbon\Carbon::parse($validated['new_end_date']);

        if ($newEnd->lessThanOrEqualTo($oldEnd)) {
            return back()->with('error', 'Tanggal selesai baru harus lebih akhir daripada tanggal selesai saat ini.');
        }

        if ($rental->extensions()->where('status', 'diajukan')->exists()) {
            return back()->with('error', 'Peminjaman ini masih memiliki pengajuan perpanjangan yang belum diputuskan. Setujui atau tolak pengajuan itu terlebih dahulu.');
        }

        // Batas pengajuan: paling lambat H-1 sebelum tanggal selesai lama.
        // Setelah batas itu, hanya Superadmin yang bisa mencatatnya (SRS 6.1-j-4).
        $deadline = $oldEnd->copy()->subDay();

        if (now()->greaterThan($deadline) && auth()->user()?->role !== 'superadmin') {
            return back()->with('error', 'Pengajuan perpanjangan melewati batas H-1. Perpanjangan ini ditangani manual oleh Superadmin.');
        }

        if (! DB::transaction(fn () => $rental->hasStockFor($oldEnd, $newEnd))) {
            return back()->with('error', $this->reportConflict($rental, $oldEnd, $newEnd));
        }

        // Biaya tambahan dihitung otomatis dari jumlah hari tambahan.
        $additionalDays = Extension::extraDays($oldEnd, $newEnd);
        $dailyRate = Rental::dailyFee($rental->product, $rental->duration_type, (int) $rental->quantity);
        $extensionFee = $additionalDays * $dailyRate;

        Extension::create([
            'rental_id' => $rental->id,
            'old_end_date' => $oldEnd,
            'new_end_date' => $newEnd,
            'requested_at' => now(),
            'status' => 'diajukan',
            'extension_fee' => $extensionFee,
            'notes' => $validated['notes'] ?? '',
            'requested_by' => auth()->id(),
        ]);

        return back()->with('success', "Pengajuan perpanjangan {$additionalDays} hari berhasil dicatat dan menunggu persetujuan.");
    }

    /**
     * Setujui pengajuan: tanggal selesai peminjaman ikut diperbarui.
     */
    public function approve(Extension $extension): RedirectResponse
    {
        if ($extension->status !== 'diajukan') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        [$error, $billing] = DB::transaction(function () use ($extension) {
            $rental = Rental::whereKey($extension->rental_id)->lockForUpdate()->firstOrFail();
            $extension = Extension::whereKey($extension->id)->lockForUpdate()->firstOrFail();

            if ($extension->status !== 'diajukan') {
                return ['Pengajuan ini sudah diproses sebelumnya.', null];
            }

            if ($rental->status !== 'active') {
                return ['Peminjaman ini sudah tidak berjalan, jadi perpanjangannya tidak bisa disetujui.', null];
            }

            if ($rental->isLate()) {
                return [self::LATE_MESSAGE, null];
            }

            // Hari dan biaya pengajuan dihitung dari tanggal selesai lama.
            if ($rental->end_date->format('Y-m-d H:i') !== $extension->old_end_date->format('Y-m-d H:i')) {
                return ['Tanggal selesai peminjaman sudah berubah sejak pengajuan ini dibuat. Tolak pengajuan ini, lalu ajukan ulang.', null];
            }

            if (! $rental->hasStockFor($extension->old_end_date, $extension->new_end_date)) {
                return [$this->reportConflict($rental, $extension->old_end_date, $extension->new_end_date), null];
            }

            $extension->update([
                'status' => 'disetujui',
                'approved_by' => auth()->id(),
                'decided_at' => now(),
            ]);

            $rental->update([
                'end_date' => $extension->new_end_date,
                'rental_fee' => (float) $rental->rental_fee + (float) $extension->extension_fee,
            ]);

            return [null, $this->billExtension($rental, $extension)];
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', "Perpanjangan disetujui. Tanggal selesai diperbarui menjadi {$extension->new_end_date->format('d-m-Y H:i')}.{$billing}");
    }

    /**
     * Masukkan biaya perpanjangan ke invoice booking, lalu kembalikan
     * keterangannya untuk pesan ke admin.
     */
    private function billExtension(Rental $rental, Extension $extension): string
    {
        $fee = (float) $extension->extension_fee;

        if ($fee <= 0) {
            return '';
        }

        $rupiah = fn (float $value) => 'Rp'.number_format($value, 0, ',', '.');
        $amount = $rupiah($fee);
        $invoice = $this->invoiceService->findForRental($rental);

        if (! $invoice) {
            return " Booking ini belum punya invoice, jadi biaya tambahan {$amount} belum ditagih. Buat invoice-nya di menu Invoice.";
        }

        $quantity = max(1, (int) $rental->quantity);

        // Sama seperti saat ACC, promo hanya dipakai bila masih berlaku ketika disetujui.
        $promo = $this->invoiceService->promoDiscount(collect([
            $rental->replicate()->fill(['rental_fee' => $fee]),
        ]));

        $this->invoiceService->addLine($invoice, [
            'name' => 'Perpanjangan '.($rental->product->name ?? 'Alat Rental'),
            'duration' => "+{$extension->additional_days} Hari",
            'price' => round($fee / $quantity, 2),
            'qty' => $quantity,
            'subtotal' => $fee,
        ], $promo['amount']);

        if ($promo['amount'] > 0) {
            return " Biaya tambahan {$amount} dipotong promo {$promo['label']} {$rupiah($promo['amount'])}, jadi {$rupiah($fee - $promo['amount'])} masuk ke invoice {$invoice->invoice_number}.";
        }

        return " Biaya tambahan {$amount} sudah masuk ke invoice {$invoice->invoice_number}.";
    }

    /**
     * Laporkan bentrok ke Superadmin, lalu kembalikan pesannya untuk admin.
     */
    private function reportConflict(Rental $rental, $oldEnd, $newEnd): string
    {
        return "Perpanjangan bentrok dengan booking lain: stok {$rental->product->name} tidak mencukupi pada tanggal tambahan."
            .$this->conflictService->reportRental('perpanjangan', $rental, $oldEnd, $newEnd);
    }

    /**
     * Tolak pengajuan perpanjangan.
     */
    public function reject(Extension $extension): RedirectResponse
    {
        if ($extension->status !== 'diajukan') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $extension->update([
            'status' => 'ditolak',
            'approved_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan perpanjangan ditolak.');
    }
}
