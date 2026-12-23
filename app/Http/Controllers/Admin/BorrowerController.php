<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BorrowerRequest;
use App\Models\Borrower;
use App\Models\Invoice;
use App\Models\Rental;
use App\Support\MediaFile;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BorrowerController extends Controller
{
    /**
     * Folder privat untuk foto identitas peminjam.
     * SRS 6.1-a-7: selfie & KTP hanya dapat dibuka oleh Admin/Superadmin yang login.
     */
    private const SELFIE_DIR = 'borrowers/selfies';

    private const KTP_DIR = 'borrowers/ktp';

    public function index(Request $request): Response
    {
        ValidationRules::validateSearch($request, [
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $search = trim((string) $request->query('search'));
        $date = $request->query('date');

        $query = Borrower::query()
            ->withCount([
                'rentals as total_rentals_count' => function ($q) {
                    $q->where('status', '!=', 'cancelled');
                },
                'rentals as active_rentals_count' => function ($q) {
                    $q->whereIn('status', ['pending', 'active']);
                },
                'rentals as completed_rentals_count' => function ($q) {
                    $q->where('status', 'completed');
                },
                'invoices as invoices_count',
            ]);

        // SRS 6.1-g-6: cari berdasarkan ID, nama, nomor WhatsApp, atau tanggal pinjam.
        if (preg_match('/^#(\d{1,18})$/', $search, $match)) {
            $query->whereKey((int) $match[1]);
        } elseif ($search !== '') {
            $id = preg_match('/^\d{1,18}$/', $search) ? (int) $search : null;

            $query->where(function ($q) use ($search, $id) {
                $q->when($id, fn ($q) => $q->whereKey($id))
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('whatsapp_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Peminjam yang masa sewanya mencakup tanggal tersebut.
        if ($date) {
            $query->whereHas('rentals', function ($q) use ($date) {
                $q->where('status', '!=', 'cancelled')
                  ->whereDate('start_date', '<=', $date)
                  ->whereDate('end_date', '>=', $date);
            });
        }

        // Secara otomatis urutkan dari A ke Z berdasarkan nama peminjam
        $query->orderBy('name', 'asc');

        // Paginasi maksimal 10 data per halaman
        $borrowers = $query->paginate(10)->withQueryString();

        return Inertia::render('Admin/Borrowers/Index', [
            'borrowers' => $borrowers,
            'filters' => [
                'search' => $search,
                'date' => $date,
            ],
            'total_borrowers' => Borrower::count(),
        ]);
    }

    /**
     * Detail Peminjam (Borrower 360): profil + peminjaman + invoice + riwayat.
     */
    public function show(Request $request, Borrower $borrower): Response
    {
        ValidationRules::validateSearch($request);

        $rentals = Rental::with(['product'])
            ->where('borrower_id', $borrower->id)
            ->orderByDesc('start_date')
            ->get();

        $activeRentals = $rentals
            ->whereIn('status', ['pending', 'active'])
            ->values();

        $historyRentals = $rentals
            ->whereIn('status', ['completed', 'cancelled'])
            ->values();

        $invoices = Invoice::with(['rental.product'])
            ->where('borrower_id', $borrower->id)
            ->latest()
            ->get();

        return Inertia::render('Admin/Borrowers/Show', [
            'borrower' => $borrower,
            'active_rentals' => $activeRentals,
            'history_rentals' => $historyRentals,
            'invoices' => $invoices,
            'summary' => [
                'total_rentals' => $rentals->where('status', '!=', 'cancelled')->count(),
                'active_rentals' => $activeRentals->count(),
                'completed_rentals' => $rentals->where('status', 'completed')->count(),
                'cancelled_rentals' => $rentals->where('status', 'cancelled')->count(),
                'invoices_count' => $invoices->count(),
                'total_spent' => (float) $invoices->sum('total_amount'),
                'total_units' => (int) $rentals->sum('quantity'),
            ],
        ]);
    }

    public function store(BorrowerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $selfiePath = $validated['selfie_url'] ?? '';
        if ($request->hasFile('selfie')) {
            // Disimpan di disk privat (storage/app/private), bukan folder publik.
            $selfiePath = $request->file('selfie')->store(self::SELFIE_DIR, 'local');
        }

        $ktpPath = $validated['ktp_url'] ?? '';
        if ($request->hasFile('ktp')) {
            $ktpPath = $request->file('ktp')->store(self::KTP_DIR, 'local');
        }

        if (empty($selfiePath)) {
            return back()->with('error', 'Foto selfie peminjam wajib diisi.');
        }

        if (empty($ktpPath)) {
            return back()->with('error', 'Foto KTP asli peminjam wajib diisi.');
        }

        Borrower::create([
            'name' => $validated['name'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'email' => $validated['email'],
            'address' => $validated['address'],
            'selfie_path' => $selfiePath,
            'ktp_path' => $ktpPath,
            'is_verified' => true,
        ]);

        return back()->with('success', "Data peminjam '{$validated['name']}' berhasil disimpan.");
    }

    public function update(BorrowerRequest $request, Borrower $borrower): RedirectResponse
    {
        $validated = $request->validated();

        $updateData = [
            'name' => $validated['name'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'email' => $validated['email'],
            'address' => $validated['address'],
        ];

        // Simpan nilai lama untuk pembersihan berkas setelah update berhasil.
        $oldSelfie = $borrower->getRawOriginal('selfie_path');
        $oldKtp = $borrower->getRawOriginal('ktp_path');

        if ($request->hasFile('selfie')) {
            $updateData['selfie_path'] = $request->file('selfie')->store(self::SELFIE_DIR, 'local');
        } elseif (!empty($validated['selfie_url'])) {
            $updateData['selfie_path'] = $validated['selfie_url'];
        }

        if ($request->hasFile('ktp')) {
            $updateData['ktp_path'] = $request->file('ktp')->store(self::KTP_DIR, 'local');
        } elseif (!empty($validated['ktp_url'])) {
            $updateData['ktp_path'] = $validated['ktp_url'];
        }

        $borrower->update($updateData);

        // Hapus berkas fisik lama bila benar-benar diganti.
        if (array_key_exists('selfie_path', $updateData) && $oldSelfie !== $updateData['selfie_path']) {
            MediaFile::delete($oldSelfie, 'borrowers');
        }

        if (array_key_exists('ktp_path', $updateData) && $oldKtp !== $updateData['ktp_path']) {
            MediaFile::delete($oldKtp, 'borrowers');
        }

        return back()->with('success', "Data peminjam '{$borrower->name}' berhasil diperbarui.");
    }

    public function destroy(Borrower $borrower): RedirectResponse
    {
        $name = $borrower->name;

        // SRS 6.2-g-5: peminjam dengan booking aktif tidak boleh dihapus.
        $activeRentals = $borrower->rentals()
            ->whereIn('status', ['pending', 'active'])
            ->count();

        if ($activeRentals > 0) {
            return back()->with('error', "Data peminjam '{$name}' tidak dapat dihapus karena masih memiliki {$activeRentals} peminjaman aktif atau menunggu ACC.");
        }

        // Riwayat & invoice harus tetap utuh (SRS 4.5.1: riwayat tidak dapat dihapus).
        if ($borrower->rentals()->exists() || $borrower->invoices()->exists()) {
            return back()->with('error', "Data peminjam '{$name}' tidak dapat dihapus karena sudah memiliki riwayat peminjaman atau invoice.");
        }

        $selfiePath = $borrower->getRawOriginal('selfie_path');
        $ktpPath = $borrower->getRawOriginal('ktp_path');

        $borrower->delete();

        MediaFile::delete($selfiePath, 'borrowers');
        MediaFile::delete($ktpPath, 'borrowers');

        return back()->with('success', "Data peminjam '{$name}' berhasil dihapus.");
    }

    /**
     * Sajikan foto identitas dari folder privat hanya untuk pengguna yang login.
     */
    public function photo(Borrower $borrower, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['selfie', 'ktp'], true), 404);

        $column = $type === 'selfie' ? 'selfie_path' : 'ktp_path';
        $resolved = MediaFile::resolve($borrower->getRawOriginal($column));

        abort_if($resolved === null, 404);

        [$disk, $path] = $resolved;

        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
