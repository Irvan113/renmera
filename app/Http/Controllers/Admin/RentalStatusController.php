<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Rental;
use Inertia\Inertia;
use Inertia\Response;

class RentalStatusController extends Controller
{
    /**
     * Status penyewaan seluruh alat beserta peminjam dan tanggalnya (SRS 4.3.19).
     */
    public function index(): Response
    {
        $products = Product::with(['category', 'primaryImage', 'rentals' => function ($q) {
            // Alat yang terlambat dikembalikan tetap disewa sampai ditandai selesai.
            $q->with('borrower')
                ->where(fn ($q) => $q->where('status', 'active')
                    ->orWhere(fn ($pending) => $pending->where('status', 'pending')->where('end_date', '>=', now())))
                ->orderBy('start_date');
        }])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) {
                // Alat berstatus disewa sejak booking disimpan (SRS 6.1-i-5).
                $rentedUnits = $product->rentals->isEmpty()
                    ? 0
                    : Rental::peakUnits($product->rentals, $product->rentals->min('start_date'));

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'model_code' => $product->model_code,
                    'category' => $product->category->name ?? '-',
                    'image' => $product->primaryImage?->image_path,
                    'total_stock' => $product->total_stock,
                    'rented_units' => $rentedUnits,
                    'rentals' => $product->rentals->map(fn (Rental $rental) => [
                        'id' => $rental->id,
                        'booking_code' => $rental->booking_code,
                        'borrower_name' => $rental->borrower->name ?? '-',
                        'quantity' => (int) $rental->quantity,
                        'start_date' => $rental->start_date,
                        'end_date' => $rental->end_date,
                        'state' => $this->state($rental),
                    ])->values(),
                ];
            });

        return Inertia::render('Admin/RentalStatus/Index', [
            'products' => $products,
        ]);
    }

    private function isOut(Rental $rental): bool
    {
        return $rental->status === 'active' && $rental->start_date->lessThanOrEqualTo(now());
    }

    private function state(Rental $rental): string
    {
        return match (true) {
            $rental->status === 'pending' => 'pending',
            ! $this->isOut($rental) => 'upcoming',
            $rental->end_date->lessThan(now()) => 'late',
            default => 'rented',
        };
    }
}
