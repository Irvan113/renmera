<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rental;
use App\Services\InvoiceService;
use App\Support\ValidationRules;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RentalHistoryController extends Controller
{
    /**
     * SRS 6.1-l-1: riwayat berasal dari booking berstatus selesai atau batal,
     * hanya dapat dilihat dan dicari.
     */
    public function index(Request $request): Response
    {
        ValidationRules::validateSearch($request);

        $search = $request->query('search');
        $date = $request->query('date');

        $query = Rental::with(['borrower', 'product.category', 'creator'])
            ->whereIn('status', ['completed', 'cancelled'])
            ->latest('end_date');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('borrower', function ($bq) use ($search) {
                    $bq->where('name', 'like', "%{$search}%");
                })->orWhereHas('product', function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%")
                       ->orWhere('model_code', 'like', "%{$search}%");
                });
            });
        }

        // SRS 6.1-l-2: pencarian berdasarkan tanggal peminjaman.
        if ($date && strtotime((string) $date) !== false) {
            $query->whereDate('start_date', $date);
        }

        $history = $query->paginate(15)->withQueryString();

        return Inertia::render('Admin/History/Index', [
            'history' => $history,
            'filters' => [
                'search' => $search,
                'date' => $date,
            ],
        ]);
    }

    /**
     * Detail satu peminjaman pada riwayat. Halaman ini hanya untuk dilihat.
     */
    public function show(Rental $rental, InvoiceService $invoiceService): Response
    {
        abort_unless(in_array($rental->status, ['completed', 'cancelled'], true), 404);

        $rental->load([
            'borrower',
            'product.category',
            'product.primaryImage',
            'creator:id,name',
            'extensions.approver:id,name',
            'statusLogs' => fn ($q) => $q->reorder()->oldest()->oldest('id'),
            'statusLogs.user:id,name',
            'statusLogs.product:id,name',
        ]);

        return Inertia::render('Admin/History/Show', [
            'rental' => $rental,
            'rental_days' => Rental::rentalDays($rental->start_date, $rental->end_date),
            'invoice' => $invoiceService->findForRental($rental)?->only(['id', 'invoice_number', 'total_amount', 'payment_status']),
        ]);
    }
}
