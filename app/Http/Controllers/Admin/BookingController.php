<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BatchBookingRequest;
use App\Http\Requests\Admin\RentalRequest;
use App\Models\Borrower;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Rental;
use App\Models\RentalStatusLog;
use App\Services\BookingConflictService;
use App\Services\InvoiceService;
use App\Support\ValidationRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    private const SELFIE_DIR = 'borrowers/selfies';

    private const KTP_DIR = 'borrowers/ktp';

    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly BookingConflictService $conflictService,
    ) {
    }

    /**
     * Halaman Utama: Daftar Seluruh Alat yang Dikelola Jadwal Pinjamnya
     */
    public function index(Request $request): Response
    {
        ValidationRules::validateSearch($request, [
            'booking' => ValidationRules::SEARCH,
            'date' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'search.max' => 'Kata kunci pencarian maksimal 50 karakter.',
            'booking.max' => 'Kata kunci pencarian maksimal 50 karakter.',
            'date.date_format' => 'Tanggal pencarian tidak valid.',
        ]);

        $search = $request->query('search');
        $bookingSearch = trim((string) $request->query('booking'));
        $date = $request->query('date');

        $query = Product::with(['category', 'primaryImage'])
            ->withCount(['rentals as active_borrowers_count' => function ($q) {
                $q->where('status', 'active');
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

        // Unit yang sudah di-ACC mengurangi stok sampai ditandai Selesai atau Dibatalkan.
        $activeRentals = Rental::where('status', 'active')
            ->whereIn('product_id', $products->pluck('id'))
            ->get()
            ->groupBy('product_id');

        $products->each(fn (Product $product) => $product->setAttribute(
            'available_stock',
            max(0, $product->total_stock - Rental::peakUnits($activeRentals->get($product->id, collect()), now())),
        ));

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
            'booking_results' => $bookingSearch !== '' || $date
                ? $this->searchBookings($bookingSearch, $date)
                : null,
            'filters' => [
                'search' => $search,
                'booking' => $bookingSearch,
                'date' => $date,
            ],
        ]);
    }

    /**
     * Cari booking berdasarkan ID, nama peminjam, atau tanggal (SRS 4.1.2).
     * Tanggal cocok bila berada di dalam masa sewa. Satu booking tampil satu kali
     * walau berisi beberapa alat.
     */
    private function searchBookings(string $keyword, ?string $date): LengthAwarePaginator
    {
        $matches = Rental::query()
            ->when($keyword !== '', fn ($q) => $q->where(function ($q) use ($keyword) {
                $q->where('booking_code', 'like', "%{$keyword}%")
                    ->orWhereHas('borrower', fn ($borrower) => $borrower->where('name', 'like', "%{$keyword}%"));

                // Peminjaman lama tanpa kode booking dicari dengan nomor ID-nya.
                if (preg_match('/^#?(\d{1,18})$/', $keyword, $id)) {
                    $q->orWhere(fn ($single) => $single->whereNull('booking_code')->whereKey((int) $id[1]));
                }
            }))
            ->when($date, fn ($q) => $q
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date));

        $page = Rental::whereIn('id', (clone $matches)->whereNotNull('booking_code')->groupBy('booking_code')->selectRaw('MIN(id)'))
            ->orWhereIn('id', (clone $matches)->whereNull('booking_code')->select('id'))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'booking_page')
            ->withQueryString();

        $rentals = Rental::with(['borrower', 'product'])
            ->whereIn('id', $page->pluck('id'))
            ->orWhereIn('booking_code', $page->pluck('booking_code')->filter())
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Rental $rental) => $rental->booking_code ?? '#'.$rental->id);

        return $page->through(function (Rental $rental) use ($rentals) {
            $key = $rental->booking_code ?? '#'.$rental->id;
            $items = $rentals[$key];

            return [
                'id' => $key,
                'booking_code' => $rental->booking_code,
                'product_id' => $rental->product_id,
                'borrower_name' => $items->first()->borrower->name ?? '-',
                'whatsapp_number' => $items->first()->borrower->whatsapp_number ?? '-',
                'start_date' => $items->min('start_date'),
                'end_date' => $items->max('end_date'),
                'statuses' => $items->pluck('status_label')->unique()->values(),
                'products' => $items->map(fn (Rental $item) => [
                    'name' => $item->product->name ?? '-',
                    'quantity' => (int) $item->quantity,
                ])->values(),
            ];
        });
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

        $booked = Rental::occupying($start, $end)
            ->get()
            ->groupBy('product_id')
            ->map(fn ($rentals) => Rental::peakUnits($rentals, $start));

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

        $bookingCode = $this->generateBookingCode();

        $stockErrors = DB::transaction(function () use ($request, $validated, $items, $start, $end, $durationType, $bookingCode) {
            // Baris alat dikunci lebih dulu agar dua booking bersamaan dicek
            // bergantian. Urutan ID dibuat tetap supaya tidak saling menunggu.
            $products = Product::whereIn('id', $items->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $stockErrors = $this->stockErrors($items, $products, $start, $end);

            if ($stockErrors !== []) {
                return $stockErrors;
            }

            if ($validated['borrower_mode'] === 'new'
                && Borrower::sameWhatsapp($validated['whatsapp_number'])->exists()) {
                throw ValidationException::withMessages([
                    'whatsapp_number' => 'Nomor WhatsApp ini sudah terdaftar di Data Peminjam. Pilih peminjam yang sudah ada.',
                ]);
            }

            $borrower = $this->resolveBorrower($request, $validated);

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $dailyFee = Rental::dailyFee($product, $durationType, (int) $item['qty']);

                $rental = Rental::create([
                    'product_id' => $product->id,
                    'borrower_id' => $borrower->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    'duration_type' => $durationType,
                    'quantity' => (int) $item['qty'],
                    'rental_fee' => $dailyFee * Rental::rentalDays($start, $end),
                    'status' => 'pending',
                    'booking_code' => $bookingCode,
                    'created_by' => auth()->id(),
                    'notes' => $validated['notes'] ?? '',
                ]);

                $rental->logStatus('pending', 'Booking batch dibuat');
            }

            return [];
        });

        if ($stockErrors !== []) {
            $borrower = $validated['borrower_mode'] === 'existing' ? Borrower::find($validated['borrower_id']) : null;

            $reported = $this->conflictService->report('booking', [
                'borrower_id' => $borrower?->id,
                'borrower_name' => $borrower->name ?? $validated['name'],
                'borrower_whatsapp' => $borrower->whatsapp_number ?? $validated['whatsapp_number'],
            ], $items->pluck('qty', 'product_id')->map(fn ($qty) => (int) $qty)->all(), $start, $end);

            if ($reported !== '') {
                $stockErrors['items'] = trim($reported);
            }

            throw ValidationException::withMessages($stockErrors);
        }

        return redirect()
            ->route('admin.bookings.batch', $bookingCode)
            ->with('success', 'Booking baru berhasil dibuat dan menunggu ACC. Setelah di-ACC invoice otomatis terbit.');
    }

    /**
     * Pesan untuk setiap alat yang stoknya kurang (pending ikut mengunci stok).
     *
     * @return array<string, string>
     */
    private function stockErrors($items, $products, Carbon $start, Carbon $end): array
    {
        $errors = [];

        foreach ($items as $index => $item) {
            $product = $products->get($item['product_id']);
            $available = max(0, $product->total_stock - Rental::bookedUnits($product->id, $start, $end));

            if ($item['qty'] > $available) {
                $errors["items.{$index}.qty"] = "Stok {$product->name} tidak mencukupi untuk tanggal tersebut (tersisa {$available} unit).";
            }
        }

        return $errors;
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
        $invoice = $this->invoiceService->findForRental($first);

        $hasPending = $rentals->contains(fn ($rental) => $rental->status === 'pending');
        $allCancelled = $rentals->every(fn ($rental) => $rental->status === 'cancelled');

        return Inertia::render('Admin/Bookings/Batch', [
            'booking_code' => $code,
            'borrower' => $first->borrower,
            'rentals' => $rentals,
            'invoice' => $invoice,
            'has_pending' => $hasPending,
            'is_cancelled' => $allCancelled,
            'products_list' => Product::where('is_available', true)
                ->orderBy('name')
                ->get(['id', 'name', 'price_full_day', 'price_half_day', 'total_stock']),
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
            // Baca ulang dengan kunci agar klik ACC ganda tidak menagih dua kali.
            $pendingIds = Rental::where('booking_code', $code)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->pluck('id');

            $existing = Invoice::where('booking_code', $code)->first();

            foreach ($rentals->whereIn('id', $pendingIds) as $rental) {
                $rental->update(['status' => 'active']);
                $rental->logStatus('active', 'Booking batch disetujui (ACC)');

                // Alat yang baru di-ACC setelah invoice terbit ikut ditagih.
                if ($existing) {
                    $existing = $this->invoiceService->addLine(
                        $existing,
                        $this->invoiceService->rentalLine($rental),
                        $this->invoiceService->promoDiscount(collect([$rental]))['amount'],
                    );
                }
            }

            // Alat yang dibatalkan sebelum ACC tidak ikut ditagih.
            $fresh = Rental::with(['borrower', 'product'])
                ->where('booking_code', $code)
                ->whereIn('status', ['active', 'completed'])
                ->orderBy('id')
                ->get();

            return $this->invoiceService->issueForRentals($fresh, $code);
        });

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Booking {$code} berhasil di-ACC. Invoice {$invoice->invoice_number} siap dicetak.".$this->promoNote($invoice));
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
        ValidationRules::validateSearch($request);

        $product->load(['category', 'primaryImage']);

        $search = $request->query('search');
        $filterStatus = $request->query('status', 'active'); // active / all / completed

        $rentalsQuery = Rental::with(['borrower', 'extensions.requester', 'extensions.approver'])
            ->where('product_id', $product->id);

        if ($filterStatus === 'active') {
            // Tampilkan peminjaman yang menunggu ACC maupun yang sedang berjalan.
            // Alat yang terlambat dikembalikan tetap tampil sampai ditandai selesai.
            $rentalsQuery->where(function ($q) {
                $q->where('status', 'active')
                    ->orWhere(function ($pending) {
                        $pending->where('status', 'pending')->where('end_date', '>=', now());
                    });
            });
        } elseif ($filterStatus === 'pending') {
            $rentalsQuery->where('status', 'pending');
        } elseif ($filterStatus === 'completed') {
            $rentalsQuery->where('status', 'completed');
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

        if (! $product->is_available) {
            return back()->with('error', "{$product->name} sedang nonaktif, jadi tidak bisa dibooking. Aktifkan dulu di Kelola Katalog.");
        }

        $borrower = Borrower::findOrFail($validated['borrower_id']);

        $saved = DB::transaction(function () use ($product, $borrower, $validated) {
            // Kunci baris alat agar dua booking bersamaan dicek bergantian
            // (menghitung peminjaman yang masih menunggu ACC maupun yang sudah aktif).
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            if (Rental::bookedUnits($product->id, $validated['start_date'], $validated['end_date']) >= $product->total_stock) {
                return false;
            }

            $rental = Rental::create([
                'product_id' => $product->id,
                'borrower_id' => $borrower->id,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'duration_type' => $validated['duration_type'] ?? '24_jam',
                'quantity' => 1,
                'rental_fee' => Rental::dailyFee($product, $validated['duration_type'] ?? '24_jam', 1)
                    * Rental::rentalDays($validated['start_date'], $validated['end_date']),
                'status' => 'pending',
                'booking_code' => $this->generateBookingCode(),
                'created_by' => auth()->id(),
                'notes' => $validated['notes'] ?? '',
            ]);

            // SRS 6.1-i-5: catat status awal pada riwayat status alat.
            $rental->logStatus('pending', 'Booking dibuat');

            return true;
        });

        if (! $saved) {
            $reported = $this->conflictService->report('booking', [
                'borrower_id' => $borrower->id,
                'borrower_name' => $borrower->name,
                'borrower_whatsapp' => $borrower->whatsapp_number,
            ], [$product->id => 1], $validated['start_date'], $validated['end_date']);

            return back()->with('error', "Stok {$product->name} tidak mencukupi untuk rentang tanggal tersebut (tersedia {$product->total_stock} unit).{$reported}");
        }

        return back()->with('success', "Peminjam '{$borrower->name}' berhasil ditambahkan ke unit {$product->name} dan menunggu ACC.");
    }

    /**
     * Edit / Perpanjang tanggal sewa
     */
    public function updateBooking(RentalRequest $request, Rental $rental): RedirectResponse
    {
        // SRS 6.1-l-1: riwayat (selesai atau batal) hanya dapat dilihat dan dicari.
        if (in_array($rental->status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Booking yang sudah selesai atau batal tidak bisa diubah lagi. Buat booking baru bila alatnya disewa kembali.',
            ]);
        }

        $validated = $request->validated();

        $approved = $rental->wasApproved();

        if ($approved && $validated['status'] === 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Booking yang sudah di-ACC tidak bisa dikembalikan ke Menunggu ACC.',
            ]);
        }

        // Status Aktif untuk booking yang belum di-ACC harus lewat ACC, supaya
        // invoice ikut terbit.
        $needsApproval = ! $approved && $validated['status'] === 'active';

        if ($needsApproval) {
            $validated['status'] = 'pending';
        }

        // Mengundurkan tanggal selesai sama dengan perpanjangan.
        if ($rental->isLate() && $validated['status'] === 'active'
            && Carbon::parse($validated['end_date'])->greaterThan($rental->end_date)) {
            throw ValidationException::withMessages([
                'end_date' => 'Peminjam ini sudah terlambat mengembalikan alat, jadi tanggal selesainya tidak bisa diundur.',
            ]);
        }

        $this->conflictService->transaction(function () use ($rental, $validated, $approved) {
            $this->ensureScheduleAvailable($rental, $validated);

            $oldDays = Rental::rentalDays($rental->start_date, $rental->end_date);
            $newDays = Rental::rentalDays($validated['start_date'], $validated['end_date']);
            $dailyFee = Rental::dailyFee($rental->product, $rental->duration_type, (int) $rental->quantity);

            if (! $approved && $newDays !== $oldDays) {
                // Booking yang belum di-ACC belum punya invoice, jadi biayanya
                // mengikuti jumlah hari yang baru.
                $validated['rental_fee'] = $dailyFee * $newDays;
            } elseif ($approved && $validated['status'] === 'active') {
                // Hari tambahan setelah ACC ditagih lewat pengajuan perpanjangan.
                $billedDays = $dailyFee > 0 ? (int) round((float) $rental->rental_fee / $dailyFee) : 0;

                if ($newDays > max($oldDays, $billedDays)) {
                    throw ValidationException::withMessages([
                        'end_date' => 'Untuk menambah hari sewa, isi "Ajukan Tanggal Selesai Baru" lalu setujui, supaya biaya tambahannya masuk ke invoice.',
                    ]);
                }
            }

            $statusChanged = $rental->status !== $validated['status'];

            $rental->update($validated);

            if ($statusChanged) {
                $rental->logStatus($validated['status'], 'Perubahan status oleh admin');
            }
        });

        if ($needsApproval) {
            return $this->approve($rental);
        }

        return back()->with('success', 'Jadwal peminjaman berhasil diperbarui.');
    }

    /**
     * Ganti alat pada booking yang belum selesai (SRS 4.3.18). Jumlah dan jadwalnya
     * tetap, biayanya mengikuti harga alat baru.
     */
    public function changeGear(Request $request, Rental $rental): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_available', true)],
        ], [
            'product_id.required' => 'Pilih alat penggantinya.',
            'product_id.exists' => 'Alat pengganti tidak ditemukan atau sedang nonaktif.',
        ]);

        $message = $this->conflictService->transaction(function () use ($rental, $validated) {
            $rental = Rental::whereKey($rental->id)->lockForUpdate()->firstOrFail();
            $newProduct = Product::whereKey($validated['product_id'])->lockForUpdate()->firstOrFail();

            $this->ensureGearCanChange($rental, $newProduct);

            $oldProduct = $rental->product;
            $oldFee = (float) $rental->rental_fee;
            $newDailyFee = Rental::dailyFee($newProduct, $rental->duration_type, (int) $rental->quantity);
            $newFee = $newDailyFee * Rental::rentalDays($rental->start_date, $rental->end_date);

            // Alat lama dicatat kembali tersedia sebelum barisnya pindah ke alat baru.
            $rental->logStatus('replaced', "Diganti dengan {$newProduct->name}");
            $rental->update(['product_id' => $newProduct->id, 'rental_fee' => $newFee]);
            $rental->logStatus($rental->status, "Menggantikan {$oldProduct->name}");

            // Perpanjangan yang belum diputuskan ikut memakai harga alat baru.
            $rental->extensions()->where('status', 'diajukan')->get()
                ->each(fn ($extension) => $extension->update([
                    'extension_fee' => $extension->additional_days * $newDailyFee,
                ]));

            return "{$oldProduct->name} diganti dengan {$newProduct->name}."
                .$this->billGearChange($rental, $oldProduct, $newProduct, $newFee - $oldFee);
        });

        return back()->with('success', $message);
    }

    private function ensureGearCanChange(Rental $rental, Product $newProduct): void
    {
        $reject = fn (string $message) => throw ValidationException::withMessages(['product_id' => $message]);

        if (! in_array($rental->status, ['pending', 'active'], true)) {
            $reject('Alat pada booking yang sudah selesai atau batal tidak bisa diganti.');
        }

        if ($rental->product_id === $newProduct->id) {
            $reject('Pilih alat yang berbeda dari alat sekarang.');
        }

        $alreadyBooked = $rental->booking_code && Rental::where('booking_code', $rental->booking_code)
            ->where('product_id', $newProduct->id)
            ->whereIn('status', ['pending', 'active'])
            ->exists();

        if ($alreadyBooked) {
            $reject("{$newProduct->name} sudah ada di booking ini.");
        }

        // Untuk sewa yang sedang berjalan, alat baru hanya perlu tersedia mulai sekarang.
        $start = $rental->status === 'active' ? $rental->start_date->max(now()) : $rental->start_date;
        $end = $rental->end_date->max($start->copy()->addMinute());

        $candidate = $rental->replicate()->forceFill(['id' => $rental->id, 'product_id' => $newProduct->id]);

        if (! $candidate->hasStockFor($start, $end)) {
            throw new BookingConflictException(
                "Stok {$newProduct->name} tidak mencukupi pada jadwal booking ini.",
                'ganti_alat', 'product_id', $candidate, $start, $end,
            );
        }
    }

    /**
     * Masukkan selisih harga ke invoice yang sudah menagih alat lama, lalu
     * kembalikan keterangannya untuk pesan ke admin.
     */
    private function billGearChange(Rental $rental, Product $oldProduct, Product $newProduct, float $difference): string
    {
        // Alat yang belum di-ACC belum ditagih, walau alat lain pada booking ini sudah.
        if ($rental->status === 'pending' && $rental->booking_code) {
            return ' Biaya booking sudah mengikuti harga alat baru.';
        }

        $invoice = $this->invoiceService->findForRental($rental);

        if (! $invoice) {
            return ' Booking ini belum punya invoice.';
        }

        $rupiah = fn (float $amount) => 'Rp '.number_format($amount, 0, ',', '.');
        $quantity = max(1, (int) $rental->quantity);

        $overpaid = $this->invoiceService->adjustForGearChange($invoice, [
            'name' => "Ganti alat: {$oldProduct->name} menjadi {$newProduct->name} (selisih harga)",
            'duration' => '-',
            'price' => round($difference / $quantity, 2),
            'qty' => $quantity,
            'subtotal' => $difference,
        ]);

        $message = match (true) {
            $difference > 0 => " Tagihan invoice {$invoice->invoice_number} bertambah {$rupiah($difference)}.",
            $difference < 0 => " Tagihan invoice {$invoice->invoice_number} berkurang {$rupiah(-$difference)}.",
            default => " Tagihan invoice {$invoice->invoice_number} tetap sama.",
        };

        if ((float) $invoice->discount > 0) {
            $message .= ' Diskon invoice tidak dihitung ulang, jadi periksa lagi di halaman invoice.';
        }

        return $overpaid > 0
            ? $message." Peminjam kelebihan bayar {$rupiah($overpaid)}."
            : $message;
    }

    /**
     * Tolak perubahan jadwal atau status yang membuat alat terpesan melebihi stok.
     * Jadwal yang tetap berada di dalam rentang lama tidak perlu dicek ulang.
     */
    private function ensureScheduleAvailable(Rental $rental, array $validated): void
    {
        if (! in_array($validated['status'], ['pending', 'active'], true)) {
            return;
        }

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);

        $withinOldSchedule = in_array($rental->status, ['pending', 'active'], true)
            && $start->greaterThanOrEqualTo($rental->start_date->copy()->startOfMinute())
            && $end->lessThanOrEqualTo($rental->end_date);

        if (! $withinOldSchedule && ! $rental->hasStockFor($start, $end)) {
            throw new BookingConflictException(
                "Jadwal bentrok dengan booking lain: stok {$rental->product->name} tidak mencukupi pada tanggal tersebut.",
                'jadwal', 'end_date', $rental, $start, $end,
            );
        }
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

        $invoice = DB::transaction(function () use ($rental) {
            $rental->update(['status' => 'active']);
            $rental->logStatus('active', 'Peminjaman disetujui (ACC)');

            return $this->invoiceService->issueForRentals(collect([$rental]));
        });

        return back()->with('success', "Peminjaman '{$rental->borrower->name}' berhasil di-ACC dan kini aktif. Invoice {$invoice->invoice_number} siap dicetak.".$this->promoNote($invoice));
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
        // SRS 6.1-l-1: riwayat (selesai atau batal) hanya dapat dilihat dan dicari.
        if (in_array($rental->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'Riwayat peminjaman tidak dapat dihapus.');
        }

        if ($rental->status === 'active') {
            return back()->with('error', 'Peminjaman yang sudah di-ACC tidak dapat dihapus. Ubah statusnya menjadi Selesai atau Dibatalkan.');
        }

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

        return Borrower::create([
            'name' => $validated['name'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'email' => $validated['email'],
            'address' => $validated['address'],
            'selfie_path' => $request->file('selfie')->store(self::SELFIE_DIR, 'local'),
            'ktp_path' => $request->file('ktp')->store(self::KTP_DIR, 'local'),
            'is_verified' => true,
        ]);
    }

    private function generateBookingCode(): string
    {
        do {
            $code = 'BK-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Rental::where('booking_code', $code)->exists());

        return $code;
    }

    /**
     * Keterangan diskon promosi pada invoice yang terbit saat ACC.
     */
    private function promoNote(Invoice $invoice): string
    {
        return $invoice->wasRecentlyCreated && (float) $invoice->discount > 0
            ? ' Diskon promosi Rp '.number_format((float) $invoice->discount, 0, ',', '.').' sudah dipotong.'
            : '';
    }
}
