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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly PdfService $pdf,
        private readonly InvoiceService $invoiceService,
    ) {
    }

    public function index(): InertiaResponse
    {
        $invoices = Invoice::with(['borrower', 'rental.product', 'creator'])
            ->latest()
            ->paginate(10);

        $borrowers = Borrower::orderBy('name', 'asc')->get();
        $products = Product::where('is_available', true)->get();
        $rentals = Rental::with(['borrower', 'product'])
            ->whereIn('status', ['pending', 'active'])
            ->latest()
            ->get();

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
        $downPayment = (float) ($validated['down_payment'] ?? 0);
        $balanceDue = max(0, $totalAmount - $downPayment);

        // SRS 6.1-k-1: satu booking hanya memiliki satu invoice.
        $rentalId = $validated['rental_id'] ?? null;

        if ($rentalId && Invoice::where('rental_id', $rentalId)->exists()) {
            return back()->with('error', 'Peminjaman tersebut sudah memiliki invoice. Satu peminjaman hanya boleh memiliki satu invoice.');
        }

        $borrower = Borrower::findOrFail($validated['borrower_id']);

        $invoice = DB::transaction(function () use ($validated, $subtotal, $discount, $totalAmount, $downPayment, $balanceDue, $borrower) {
            return Invoice::create([
                'invoice_number' => $this->invoiceService->nextNumber(),
                'borrower_id' => $borrower->id,
                'recipient_name' => $borrower->name,
                'created_by' => auth()->id(),
                'rental_id' => $validated['rental_id'] ?? null,
                'items' => $validated['items'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'down_payment' => $downPayment,
                'balance_due' => $balanceDue,
                'payment_status' => $validated['payment_status'],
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
     * Unduh invoice sebagai berkas PDF (SRS 4.3.21).
     */
    public function download(Invoice $invoice): Response
    {
        $invoice->load(['borrower', 'creator']);

        $shop = $this->pdf->shopData();

        $safeNumber = str_replace(['/', '\\'], '-', $invoice->invoice_number);

        return $this->pdf->download('pdf.invoice', [
            'shop' => $shop,
            'invoice' => $invoice,
            'recipientName' => $invoice->recipient_name ?: ($invoice->borrower->name ?? '-'),
            'creatorName' => $invoice->creator->name ?? 'Admin',
            'terms' => $shop['invoice_terms'],
        ], 'invoice-'.$safeNumber.'.pdf');
    }

    /**
     * Perbarui status pembayaran / DP invoice.
     */
    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:unpaid,down_payment,paid'],
        ]);

        $downPayment = $validated['down_payment'] ?? $invoice->down_payment;
        $balanceDue = max(0, (float) $invoice->total_amount - (float) $downPayment);

        $invoice->update([
            'down_payment' => $downPayment,
            'balance_due' => $balanceDue,
            'payment_status' => $validated['payment_status'],
        ]);

        return back()->with('success', "Status invoice {$invoice->invoice_number} berhasil diperbarui.");
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $invoiceNumber = $invoice->invoice_number;
        $invoice->delete();

        return back()->with('success', "Invoice {$invoiceNumber} berhasil dihapus.");
    }

}
