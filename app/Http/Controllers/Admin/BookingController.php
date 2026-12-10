<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BatchBookingRequest;
use App\Http\Requests\Admin\RentalRequest;
use App\Models\Borrower;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Rental;
use App\Models\RentalStatusLog;
use App\Services\InvoiceService;
use App\Support\ValidationRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    private const SELFIE_DIR = 'borrowers/selfies';

    private const KTP_DIR = 'borrowers/ktp';

    public function __construct(private readonly InvoiceService $invoiceService)
    {
    }

    /**
     * Halaman Utama: Daftar Seluruh Alat yang Dikelola Jadwal Pinjamnya
     */
    public function index(Request $request): Response
    {
        $request->validate(['search' => ValidationRules::SEARCH]);

        $search = $request->query('search');

        $query = Product::with(['category', 'primaryImage'])
            ->withCount(['rentals as active_borrowers_count' => function ($q) {
                $q->where('status', 'active')->where('end_date', '>=', now());
            }])
            ->withCount(['rentals as pending_borrowers_count' => function ($q) {
                $q->where('status', 'pending');
            }]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('model_code', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(12)->withQueryString();

        // Booking batch yang masih menunggu ACC, dikelompokkan per kode booking.
        $pendingGroups = Rental::with(['borrower', 'product'])
            ->where('status', 'pending')
            ->whereNotNull('booking_code')
            ->latest()
            ->get()
            ->groupBy('booking_code')
            ->map(function ($items, $code) {
                $first = $items->first();

                return [
                    'booking_code' => $code,
                    'borrower_name' => $first->borrower->name ?? '-',
                    'whatsapp_number' => $first->borrower->whatsapp_number ?? '-',
                    'start_date' => $first->start_date,
                    'end_date' => $first->end_date,
                    'total_units' => (int) $items->sum('quantity'),
                    'total_amount' => (float) $items->sum(fn ($rental) => (float) $rental->rental_fee),
                    'products' => $items->map(fn ($rental) => [
                        'name' => $rental->product->name ?? '-',
                        'quantity' => (int) $rental->quantity,
                    ])->values(),
                ];
            })
            ->values();

        return Inertia::render('Admin/Bookings/Index', [
            'products' => $products,
            'pending_groups' => $pendingGroups,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Halaman form booking baru (bisa multi alat / batch).
     */
    public function create(): Response
    {
        $borrowers = Borrower::orderBy('name', 'asc')
            ->select('id', 'name', 'whatsapp_number')
            ->get();

        $products = Product::with('primaryImage')
            ->where('is_available', true)
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'model_code', 'price_full_day', 'price_half_day', 'total_stock']);

        return Inertia::render('Admin/Bookings/Create', [
            'borrowers_list' => $borrowers,
            'products_list' => $products,
        ]);
    }

    /**
     * Cek sisa stok untuk rentang tanggal tertentu (dipakai form booking live).
     */
    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);

        $booked = Rental::whereIn('status', ['pending', 'active'])
            ->where('start_date', '<', $end)
            ->where('end_date', '>', $start)
            ->selectRaw('product_id, SUM(quantity) as booked_units')
            ->groupBy('product_id')
            ->pluck('booked_units', 'product_id');

        $products = Product::orderBy('name', 'asc')
            ->get(['id', 'total_stock'])
            ->map(function ($product) use ($booked) {
                $bookedUnits = (int) ($booked[$product->id] ?? 0);

                return [
                    'id' => $product->id,
                    'total_stock' => $product->total_stock,
                    'booked_units' => $bookedUnits,
                    'available' => max(0, $product->total_stock - $bookedUnits),
                ];
            });

        return response()->json(['products' => $products]);
    }

    /**
     * Simpan booking baru (batch): peminjam lama atau peminjam baru,
     * beberapa alat sekaligus, stok divalidasi per rentang tanggal.
     */
    public function storeBatch(BatchBookingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);
        $durationType = $validated['duration_type'];
        $items = collect($validated['items']);

        $products = Product::whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');

        // Stok terpakai pada rentang tanggal yang diminta (pending ikut mengunci stok).
        $booked = Rental::whereIn('product_id', $items->pluck('product_id'))
            ->whereIn('status', ['pending', 'active'])
            ->where('start_date', '<', $end)
            ->where('end_date', '>', $start)
            ->selectRaw('product_id, SUM(quantity) as booked_units')
            ->groupBy('product_id')
            ->pluck('booked_units', 'product_id');

        $stockErrors = [];

        foreach ($items as $index => $item) {
            $product = $products->get($item['product_id']);
            $bookedUnits = (int) ($booked[$item['product_id']] ?? 0);
            $available = max(0, ($product->total_stock ?? 0) - $bookedUnits);

            if ($item['qty'] > $available) {
                $stockErrors["items.{$index}.qty"] = "Stok {$product->name} tidak mencukupi untuk tanggal tersebut (tersisa {$available} unit).";
            }
        }

        if ($stockErrors !== []) {
            throw ValidationException::withMessages($stockErrors);
        }

        if ($validated['borrower_mode'] === 'new'
            && Borrower::where('whatsapp_number', $validated['whatsapp_number'])->exists()) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Nomor WhatsApp ini sudah terdaftar di Data Peminjam. Pilih peminjam yang sudah ada.',
            ]);
        }

        $bookingCode = $this->generateBookingCode();

        DB::transaction(function () use ($request, $validated, $items, $products, $start, $end, $durationType, $bookingCode) {
            $borrower = $this->resolveBorrower($request, $validated);

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $unitPrice = (float) ($durationType === '12_jam'
                    ? $product->price_half_day
                    : $product->price_full_day);

                $rental = Rental::create([
                    'product_id' => $product->id,
                    'borrower_id' => $borrower->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    'duration_type' => $durationType,
                    'quantity' => (int) $item['qty'],
                    'rental_fee' => $unitPrice * (int) $item['qty'],
                    'status' => 'pending',
                    'booking_code' => $bookingCode,
                    'created_by' => auth()->id(),
                    'notes' => $validated['notes'] ?? '',
                ]);

                $rental->logStatus('pending', 'Booking batch dibuat');
            }
        });

        return redirect()
            ->route('admin.bookings.batch', $bookingCode)
            ->with('success', 'Booking baru berhasil dibuat dan menunggu ACC. Setelah di-ACC invoice otomatis terbit.');
    }

    /**
     * Detail satu booking batch: daftar alat, total, status, dan aksi ACC.
     */
    public function showBatch(string $code): Response
    {
        $rentals = Rental::with(['product.primaryImage', 'borrower'])
            ->where('booking_code', $code)
            ->orderBy('id')
            ->get();

        abort_if($rentals->isEmpty(), 404);

        $first = $rentals->first();
        $invoice = Invoice::where('booking_code', $code)->first();

        $hasPending = $rentals->contains(fn ($rental) => $rental->status === 'pending');
        $allCancelled = $rentals->every(fn ($rental) => $rental->status === 'cancelled');

        return Inertia::render('Admin/Bookings/Batch', [
            'booking_code' => $code,
            'borrower' => $first->borrower,
            'rentals' => $rentals,
            'invoice' => $invoice,
            'has_pending' => $hasPending,
            'is_cancelled' => $allCancelled,
            'totals' => [
                'total_units' => (int) $rentals->sum('quantity'),
                'subtotal' => (float) $rentals->sum(fn ($rental) => (float) $rental->rental_fee),
            ],
            'period' => [
                'start_date' => $first->start_date,
                'end_date' => $first->end_date,
                'duration_type' => $first->duration_type,
            ],
        ]);
    }

    /**
     * ACC seluruh unit pada booking batch lalu terbitkan invoice otomatis.
     */
    public function approveBatch(string $code): RedirectResponse
    {
        $rentals = Rental::with(['borrower', 'product'])
            ->where('booking_code', $code)
            ->get();

        abort_if($rentals->isEmpty(), 404);

        if (! $rentals->contains(fn ($rental) => $rental->status === 'pending')) {
            return back()->with('error', 'Booking ini sudah diproses sebelumnya.');
        }

        $invoice = DB::transaction(function () use ($rentals, $code) {
            foreach ($rentals as $rental) {
                if ($rental->status !== 'pending') {
                    continue;
                }

                $rental->update(['status' => 'active']);
                $rental->logStatus('active', 'Booking batch disetujui (ACC)');
            }

            $fresh = Rental::with(['borrower', 'product'])
                ->where('booking_code', $code)
                ->orderBy('id')
                ->get();

            return $this->invoiceService->issueForRentals($fresh, $code);
        });

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Booking {$code} berhasil di-ACC. Invoice {$invoice->invoice_number} siap dicetak.");
    }

    /**
     * Tolak seluruh unit yang masih menunggu pada booking batch.
     */
    public function rejectBatch(string $code): RedirectResponse
    {
        $rentals = Rental::where('booking_code', $code)->get();

        abort_if($rentals->isEmpty(), 404);

        $pending = $rentals->where('status', 'pending');

        if ($pending->isEmpty()) {
            return back()->with('error', 'Tidak ada unit yang masih menunggu ACC pada booking ini.');
        }

        DB::transaction(function () use ($pending) {
            foreach ($pending as $rental) {
                $rental->update(['status' => 'cancelled']);
                $rental->logStatus('cancelled', 'Booking batch ditolak');
            }
        });

        return redirect()
            ->route('admin.bookings.batch', $code)
            ->with('success', "Booking {$code} telah ditolak.");
    }

    /**
     * Halaman Detail Alat Tertentu:
     * Menampilkan nama alat di judul atas, dan di bawahnya list customer-customer yang meminjam alat tersebut.
     */
    public function showGear(Request $request, Product $product): Response
    {
        $request->validate(['search' => ValidationRules::SEARCH]);

        $product->load(['category', 'primaryImage']);

        $search = $request->query('search');
        $filterStatus = $request->query('status', 'active'); // active / all / completed

        $rentalsQuery = Rental::with(['borrower', 'extensions.requester', 'extensions.approver'])
            ->where('product_id', $product->id);

        if ($filterStatus === 'active') {
            // Tampilkan peminjaman yang menunggu ACC maupun yang sedang berjalan.
            $rentalsQuery->whereIn('status', ['pending', 'active'])->where('end_date', '>=', now());
        } elseif ($filterStatus === 'pending') {
            $rentalsQuery->where('status', 'pending');
        } elseif ($filterStatus === 'completed') {
            $rentalsQuery->where(function ($q) {
                $q->where('status', 'completed')->orWhere('end_date', '<', now());
            });
        }

        if ($search) {
            $rentalsQuery->whereHas('borrower', function ($bq) use ($search) {
                $bq->where('name', 'like', "%{$search}%")
                   ->orWhere('whatsapp_number', 'like', "%{$search}%");
            });
        }

        $rentals = $rentalsQuery->orderBy('start_date', 'asc')->get();

        // SRS 4.3.19: riwayat perubahan status alat.
        $statusLogs = RentalStatusLog::with(['rental.borrower', 'user'])
            ->where('product_id', $product->id)
            ->latest()
            ->limit(20)
            ->get();

        // Daftar customer yang sudah dimasukkan ke Data Peminjam (untuk form Tambah Peminjam Baru)
        $registeredBorrowers = Borrower::orderBy('name', 'asc')->select('id', 'name', 'whatsapp_number', 'selfie_path', 'ktp_path')->get();

        return Inertia::render('Admin/Bookings/ShowGear', [
            'gear' => $product,
            'rentals' => $rentals,
            'status_logs' => $statusLogs,
            'borrowers_list' => $registeredBorrowers,
            'filters' => [
                'search' => $search,
                'status' => $filterStatus,
            ],
        ]);
    }

    /**
     * Tambahkan peminjam baru ke alat ini
     * Hanya bisa customer yang sudah terdaftar di Data Peminjam!
     */
    public function storeBorrowerToGear(RentalRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        $borrower = Borrower::findOrFail($validated['borrower_id']);

        // Cek ketersediaan stok pada rentang tanggal yang diminta
        // (menghitung peminjaman yang masih menunggu ACC maupun yang sudah aktif).
        $booked = (int) Rental::where('product_id', $product->id)
            ->whereIn('status', ['pending', 'active'])
            ->where('start_date', '<', $validated['end_date'])
            ->where('end_date', '>', $validated['start_date'])
            ->sum('quantity');

        if ($booked >= $product->total_stock) {
            return back()->with('error', "Stok {$product->name} tidak mencukupi untuk rentang tanggal tersebut (tersedia {$product->total_stock} unit).");
        }

        DB::transaction(function () use ($product, $borrower, $validated) {
            $rental = Rental::create([
                'product_id' => $product->id,
                'borrower_id' => $borrower->id,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'duration_type' => $validated['duration_type'] ?? '24_jam',
                'quantity' => 1,
                'rental_fee' => $product->price_full_day,
                'status' => 'pending',
                'created_by' => auth()->id(),
                'notes' => $validated['notes'] ?? '',
            ]);

            // SRS 6.1-i-5: catat status awal pada riwayat status alat.
            $rental->logStatus('pending', 'Booking dibuat');
        });

        return back()->with('success', "Peminjam '{$borrower->name}' berhasil ditambahkan ke unit {$product->name} dan menunggu ACC.");
    }

    /**
     * Edit / Perpanjang tanggal sewa
     */
    public function updateBooking(RentalRequest $request, Rental $rental): RedirectResponse
    {
        $validated = $request->validated();

        $statusChanged = $rental->status !== $validated['status'];

        $rental->update($validated);

        if ($statusChanged) {
            $rental->logStatus($validated['status'], 'Perubahan status oleh admin');
        }

        return back()->with('success', 'Jadwal peminjaman berhasil diperbarui.');
    }

    /**
     * Setujui (ACC) peminjaman yang masih menunggu.
     */
    public function approve(Rental $rental): RedirectResponse
    {
        // Booking batch selalu diproses sebagai satu kesatuan + invoice otomatis.
        if ($rental->booking_code) {
            return $this->approveBatch($rental->booking_code);
        }

        if ($rental->status !== 'pending') {
            return back()->with('error', 'Peminjaman ini sudah diproses sebelumnya.');
        }

        $rental->update(['status' => 'active']);
        $rental->logStatus('active', 'Peminjaman disetujui (ACC)');

        return back()->with('success', "Peminjaman '{$rental->borrower->name}' berhasil di-ACC dan kini aktif.");
    }

    /**
     * Tolak peminjaman yang masih menunggu.
     */
    public function reject(Rental $rental): RedirectResponse
    {
        // Booking batch ditolak sebagai satu kesatuan.
        if ($rental->booking_code) {
            return $this->rejectBatch($rental->booking_code);
        }

        if ($rental->status !== 'pending') {
            return back()->with('error', 'Peminjaman ini sudah diproses sebelumnya.');
        }

        $rental->update(['status' => 'cancelled']);
        $rental->logStatus('cancelled', 'Peminjaman ditolak');

        return back()->with('success', "Peminjaman '{$rental->borrower->name}' telah ditolak.");
    }

    /**
     * Hapus data peminjaman
     */
    public function destroyBooking(Rental $rental): RedirectResponse
    {
        $borrowerName = $rental->borrower->name ?? 'Peminjam';
        $rental->delete();

        return back()->with('success', "Peminjam '{$borrowerName}' berhasil dihapus dari jadwal alat ini.");
    }

    /**
     * Peminjam lama dipilih dari Data Peminjam, atau peminjam baru dibuat
     * dan otomatis tersimpan ke Data Peminjam.
     */
    private function resolveBorrower(Request $request, array $validated): Borrower
    {
        if ($validated['borrower_mode'] === 'existing') {
            return Borrower::findOrFail($validated['borrower_id']);
        }

        $selfiePath = $request->hasFile('selfie')
            ? $request->file('selfie')->store(self::SELFIE_DIR, 'local')
            : '';

        $ktpPath = $request->hasFile('ktp')
            ? $request->file('ktp')->store(self::KTP_DIR, 'local')
            : '';

        return Borrower::create([
            'name' => $validated['name'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'email' => $validated['email'],
            'address' => $validated['address'],
            'selfie_path' => $selfiePath,
            'ktp_path' => $ktpPath,
            'is_verified' => $selfiePath !== '' && $ktpPath !== '',
        ]);
    }

    private function generateBookingCode(): string
    {
        do {
            $code = 'BK-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Rental::where('booking_code', $code)->exists());

        return $code;
    }
}
