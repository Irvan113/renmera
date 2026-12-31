<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvoiceRequest;
use App\Models\Borrower;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Rental;
use App\Services\InvoiceService;
use App\Services\PdfService;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly PdfService $pdf,
        private readonly InvoiceService $invoiceService,
    ) {
    }

    public function index(): InertiaResponse|RedirectResponse
    {
        $invoices = Invoice::with(['borrower', 'rental.product', 'creator'])
            ->latest()
            ->paginate(10);

        // Halaman terakhir bisa kosong setelah invoice terakhirnya dihapus.
        if ($invoices->isEmpty() && $invoices->currentPage() > 1) {
            return redirect()->route('admin.invoices.index', ['page' => $invoices->lastPage()]);
        }

        $borrowers = Borrower::orderBy('name', 'asc')->get();
        $products = Product::where('is_available', true)->get();
        $rentals = Rental::with(['borrower', 'product'])
            ->whereIn('status', ['pending', 'active', 'completed'])
            ->whereNotIn('id', Invoice::whereNotNull('rental_id')->select('rental_id'))
            ->where(fn ($q) => $q->whereNull('booking_code')
                ->orWhereNotIn('booking_code', Invoice::whereNotNull('booking_code')->select('booking_code')))
            ->latest()
            ->get()
            ->reject(fn (Rental $rental) => $this->billingError($rental) !== null)
            ->values();

        // Ringkasan penerimaan hari ini (invoice lunas)
        $todayTotal = Invoice::where('payment_status', 'paid')
            ->whereDate('invoice_date', now()->toDateString())
            ->sum('total_amount');
        $todayCount = Invoice::where('payment_status', 'paid')
            ->whereDate('invoice_date', now()->toDateString())
            ->count();

        return Inertia::render('Admin/Invoices/Index', [
            'invoices' => $invoices,
            'borrowers' => $borrowers,
            'products' => $products,
            'rentals' => $rentals,
            'bookings' => $this->billableBookings($rentals),
            'today_total' => (float) $todayTotal,
            'today_count' => $todayCount,
        ]);
    }

    public function store(InvoiceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $subtotal = (float) $validated['subtotal'];
        $discount = (float) ($validated['discount'] ?? 0);
        $totalAmount = max(0, $subtotal - $discount);
        $payment = $this->invoiceService->paymentFields(
            $validated['payment_status'],
            (float) ($validated['down_payment'] ?? 0),
            $totalAmount,
        );

        $borrower = Borrower::findOrFail($validated['borrower_id']);

        $invoice = DB::transaction(function () use ($validated, $subtotal, $discount, $totalAmount, $payment, $borrower) {
            $rental = $this->lockBillableRental((int) $validated['rental_id']);

            if ($rental->borrower_id !== $borrower->id) {
                throw ValidationException::withMessages([
                    'borrower_id' => 'Peminjam harus sama dengan peminjam pada booking yang dipilih.',
                ]);
            }

            return Invoice::create([
                'invoice_number' => $this->invoiceService->nextNumber(),
                'borrower_id' => $borrower->id,
                'recipient_name' => $validated['recipient_name'],
                'created_by' => auth()->id(),
                'rental_id' => $rental->id,
                'booking_code' => $rental->booking_code,
                'items' => $validated['items'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                ...$payment,
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'] ?? null,
                'notes' => $validated['notes'] ?? '',
            ]);
        });

        return back()->with('success', "Invoice {$invoice->invoice_number} berhasil diterbitkan.");
    }

    /**
     * Detail invoice siap cetak.
     */
    public function show(Invoice $invoice): InertiaResponse
    {
        $invoice->load(['borrower', 'rental.product', 'creator']);

        return Inertia::render('Admin/Invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    /**
     * Unduh invoice sebagai berkas PDF (SRS 4.3.21). Tombol cetak memakai berkas
     * yang sama (?cetak=1), hanya dibuka di browser dengan dialog cetaknya.
     */
    public function download(Request $request, Invoice $invoice): Response
    {
        $invoice->load(['borrower', 'creator']);

        $shop = $this->pdf->shopData();

        $safeNumber = str_replace(['/', '\\'], '-', $invoice->invoice_number);

        $output = $request->boolean('cetak') ? 'print' : 'download';

        return $this->pdf->{$output}('pdf.invoice', [
            'shop' => $shop,
            'invoice' => $invoice,
            'recipientName' => $invoice->recipient_name ?: ($invoice->borrower->name ?? '-'),
            'creatorName' => $invoice->creator->name ?? 'Admin',
            'terms' => $shop['invoice_terms'],
        ], 'invoice-'.$safeNumber.'.pdf');
    }

    /**
     * Perbarui nama penerima, diskon, dan status pembayaran / DP invoice.
     */
    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['sometimes', 'required', 'string', ...ValidationRules::PERSON_NAME],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:unpaid,down_payment,paid'],
            'discount_type' => ['nullable', 'in:percent,nominal'],
            'discount_value' => ['nullable', 'numeric', 'min:0', Rule::when($request->input('discount_type') === 'percent', 'max:100')],
        ], [
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_name.max' => 'Nama penerima maksimal 50 karakter.',
            'recipient_name.regex' => 'Nama penerima hanya boleh berisi huruf dan spasi.',
            'discount_value.numeric' => 'Diskon harus berupa angka.',
            'discount_value.min' => 'Diskon tidak boleh kurang dari 0.',
            'discount_value.max' => 'Diskon persen harus antara 0 dan 100.',
            'down_payment.numeric' => 'Uang muka harus berupa angka.',
            'down_payment.min' => 'Uang muka tidak boleh kurang dari 0.',
        ]);

        DB::transaction(function () use ($invoice, $validated) {
            // Biaya perpanjangan bisa masuk bersamaan, jadi baca subtotal terbaru.
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->payment_status === 'paid' && $validated['payment_status'] !== 'paid') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Invoice yang sudah Lunas tidak bisa dikembalikan menjadi belum lunas.',
                ]);
            }

            $subtotal = (float) $invoice->subtotal;
            $discount = isset($validated['discount_type'])
                ? InvoiceService::discountAmount($validated['discount_type'], (float) ($validated['discount_value'] ?? 0), $subtotal)
                : (float) $invoice->discount;

            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount_value' => 'Diskon tidak boleh melebihi subtotal.']);
            }

            $total = $subtotal - $discount;
            $status = $validated['payment_status'];
            $downPayment = (float) ($validated['down_payment'] ?? ($status === 'unpaid' ? 0 : $invoice->down_payment));

            $invoice->update([
                'recipient_name' => $validated['recipient_name'] ?? $invoice->recipient_name,
                'discount' => $discount,
                'total_amount' => $total,
                ...$this->invoiceService->paymentFields($status, $downPayment, $total),
            ]);
        });

        return back()->with('success', "Invoice {$invoice->invoice_number} berhasil diperbarui.");
    }

    /**
     * Hapus invoice yang belum lunas. Booking-nya ikut dibatalkan dan masuk ke
     * riwayat penyewa; alat yang sudah dikembalikan tetap tercatat Selesai.
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        $cancelled = DB::transaction(function () use ($invoice) {
            $bookingCode = $invoice->booking_code ?? $invoice->rental?->booking_code;

            $rentals = Rental::when(
                $bookingCode,
                fn ($q) => $q->where('booking_code', $bookingCode),
                fn ($q) => $q->whereKey($invoice->rental_id),
            )->lockForUpdate()->get();

            // Invoice bisa dilunasi bersamaan, jadi baca status terbarunya.
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->payment_status === 'paid') {
                return null;
            }

            $running = $rentals->whereIn('status', ['pending', 'active']);

            foreach ($running as $rental) {
                $rental->update(['status' => 'cancelled']);
                $rental->logStatus('cancelled', "Invoice {$invoice->invoice_number} dihapus sebelum lunas");
            }

            $invoice->delete();

            return $running->count();
        });

        if ($cancelled === null) {
            return back()->with('error', "Invoice {$invoice->invoice_number} sudah Lunas, jadi tidak bisa dihapus.");
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} berhasil dihapus."
            .($cancelled > 0 ? ' Booking-nya dibatalkan dan tercatat di riwayat penyewa.' : ''));
    }

    /**
     * Booking yang bisa dibuatkan invoice, satu entri per booking, lengkap dengan
     * barang, jumlah, harga, dan durasinya untuk mengisi form (SRS 4.3.20).
     */
    private function billableBookings(Collection $rentals): Collection
    {
        return $rentals
            ->unique(fn (Rental $rental) => $rental->booking_code ?: 'rental-'.$rental->id)
            ->map(function (Rental $rental) {
                $billed = $this->invoiceService->rentalsToBill($rental);
                $promo = $this->invoiceService->promoDiscount($billed);

                return [
                    'rental_id' => $rental->id,
                    'booking_code' => $rental->booking_code,
                    'borrower_id' => $rental->borrower_id,
                    'borrower_name' => $rental->borrower->name ?? '-',
                    'start_date' => $rental->start_date,
                    'promo_discount' => $promo['amount'],
                    'promo_label' => $promo['label'],
                    'items' => $billed
                        ->map(fn (Rental $item) => $this->invoiceService->rentalLine($item))
                        ->values(),
                ];
            })
            ->values();
    }

    /**
     * Alasan peminjaman tidak bisa dibuatkan invoice manual, atau null.
     * SRS 6.1-k-1: satu booking hanya memiliki satu invoice.
     */
    private function billingError(Rental $rental): ?string
    {
        if ($rental->status === 'pending' && $rental->booking_code) {
            return 'Booking ini belum di-ACC. Invoice terbit otomatis saat booking di-ACC.';
        }

        $existing = $this->invoiceService->findForRental($rental);

        return $existing
            ? "Booking ini sudah memiliki invoice {$existing->invoice_number}. Satu booking hanya boleh memiliki satu invoice."
            : null;
    }

    private function lockBillableRental(int $rentalId): Rental
    {
        $rental = Rental::findOrFail($rentalId);

        // Kunci seluruh baris booking agar dua invoice tidak terbit bersamaan.
        Rental::when(
            $rental->booking_code,
            fn ($q) => $q->where('booking_code', $rental->booking_code),
            fn ($q) => $q->whereKey($rental->id),
        )->lockForUpdate()->get();

        if ($error = $this->billingError($rental)) {
            throw ValidationException::withMessages(['rental_id' => $error]);
        }

        return $rental;
    }

}
