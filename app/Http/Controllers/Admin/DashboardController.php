<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingConflict;
use App\Models\Category;
use App\Models\Product;
use App\Models\Rental;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        // 1. Barang yang sedang dipinjam (rentals active, termasuk yang terlambat dikembalikan)
        $activeRentalsCount = Rental::where('status', 'active')
            ->sum('quantity');

        // Peminjaman yang menunggu persetujuan admin
        $pendingRentalsCount = Rental::where('status', 'pending')->sum('quantity');

        // Total seluruh stok barang
        $totalStock = Product::sum('total_stock');

        // Barang yang tersedia untuk dipinjam di gudang
        $availableStock = max(0, $totalStock - $activeRentalsCount - $pendingRentalsCount);

        // Breakdown gear di lapangan per kategori
        $categoriesWithRentals = Category::withCount(['products as active_rentals_count' => function ($q) {
            $q->whereHas('rentals', function ($rq) {
                $rq->where('status', 'active');
            });
        }])->get();

        // Recent bookings (aktif & menunggu ACC)
        $recentBookings = Rental::with(['product.category', 'borrower'])
            ->whereIn('status', ['pending', 'active'])
            ->orderBy('start_date', 'desc')
            ->limit(5)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => [
                'borrowed_count' => $activeRentalsCount,
                'pending_count' => $pendingRentalsCount,
                'available_count' => $availableStock,
                'total_stock' => $totalStock,
            ],
            'category_breakdowns' => $categoriesWithRentals,
            'recent_bookings' => $recentBookings,
            'conflicts' => $request->user()->isSuperAdmin() ? $this->openConflicts() : null,
        ]);
    }

    /**
     * Laporan bentrok yang belum ditangani (SRS 6.1-i-6). Laporan yang gagal
     * dimuat tidak boleh membuat dashboard gagal dibuka.
     */
    private function openConflicts(): ?array
    {
        return rescue(fn () => [
            'total' => BookingConflict::open()->count(),
            'items' => BookingConflict::with(['rental:id,booking_code,product_id', 'reporter:id,name'])
                ->open()
                ->latest('updated_at')
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
