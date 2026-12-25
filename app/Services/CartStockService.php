<?php

namespace App\Services;

use App\Models\ComboPackage;
use App\Models\Product;
use App\Models\Rental;
use Illuminate\Support\Carbon;

/**
 * Batas stok untuk keranjang publik. Paket kombo memakai unit yang sama dengan
 * alat satuannya, jadi keduanya dihitung bersama per alat.
 */
class CartStockService
{
    /** ID baris keranjang: ID alat, atau "combo-" diikuti ID paket. */
    public const ITEM_ID = 'regex:/^(combo-)?[1-9][0-9]{0,17}$/';

    /**
     * Alat yang dipakai tiap baris keranjang dan unit yang tersedia per alat.
     * Tanpa tanggal, yang dihitung adalah seluruh stok.
     *
     * @param  array<int, string>  $itemIds
     * @return array{items: array<string, array<int, int>>, products: array<int, array{name: string, available: int}>}
     *         Baris yang sudah tidak disewakan berisi daftar alat kosong.
     */
    public function lookup(array $itemIds, ?string $startDate = null, ?string $endDate = null): array
    {
        $ids = collect($itemIds)->map(fn ($id) => (string) $id)->unique();
        $comboIds = $ids->filter(fn ($id) => str_starts_with($id, 'combo-'))->map(fn ($id) => (int) substr($id, 6));

        $combos = ComboPackage::where('is_active', true)->whereIn('id', $comboIds)->get()->keyBy('id');

        $components = $ids->mapWithKeys(fn ($id) => [
            $id => str_starts_with($id, 'combo-')
                ? ($combos->get((int) substr($id, 6))?->productIds() ?? [])
                : [(int) $id],
        ]);

        $products = Product::where('is_available', true)
            ->whereIn('id', $components->flatten()->unique())
            ->get(['id', 'name', 'total_stock'])
            ->keyBy('id');

        return [
            'items' => $components
                ->map(fn ($productIds) => $products->has($productIds) ? $productIds : [])
                ->all(),
            'products' => $products->map(fn (Product $product) => [
                'name' => $product->name,
                'available' => $this->available($product, $startDate, $endDate),
            ])->all(),
        ];
    }

    /**
     * Pesan bila isi keranjang melebihi stok, atau null bila cukup.
     *
     * @param  array<int, array{id: string, name: string, qty: int}>  $items
     */
    public function shortage(array $items, ?string $startDate = null, ?string $endDate = null): ?string
    {
        $stock = $this->lookup(array_column($items, 'id'), $startDate, $endDate);
        $needed = [];

        foreach ($items as $item) {
            $productIds = $stock['items'][$item['id']];

            if ($productIds === []) {
                return "{$item['name']} sudah tidak tersedia. Hapus dari keranjang untuk melanjutkan.";
            }

            foreach ($productIds as $productId) {
                $needed[$productId] = ($needed[$productId] ?? 0) + (int) $item['qty'];
            }
        }

        foreach ($needed as $productId => $quantity) {
            ['name' => $name, 'available' => $available] = $stock['products'][$productId];

            if ($quantity > $available) {
                return "Stok {$name} tidak mencukupi (tersedia {$available} unit, di keranjang {$quantity} unit).";
            }
        }

        return null;
    }

    /**
     * Pengunjung hanya memilih tanggal tanpa jam, jadi hari pertama dan hari
     * terakhir dihitung penuh.
     */
    private function available(Product $product, ?string $startDate, ?string $endDate): int
    {
        if (! $startDate || ! $endDate) {
            return max(0, $product->total_stock);
        }

        $booked = Rental::bookedUnits(
            $product->id,
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->startOfDay()->addDay(),
        );

        return max(0, $product->total_stock - $booked);
    }
}
