<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Rental;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        // 1. Barang yang sedang dipinjam (rentals active where end_date >= now)
        $activeRentalsCount = Rental::where('status', 'active')
            ->where('end_date', '>=', now())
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
                $rq->where('status', 'active')->where('end_date', '>=', now());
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
        ]);
    }
}
