<?php

namespace App\Http\Controllers;

use App\Models\ComboPackage;
use App\Models\Product;
use App\Models\Rental;
use App\Services\CartStockService;
use App\Services\InvoiceService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(
        private readonly PdfService $pdf,
        private readonly CartStockService $stock,
        private readonly InvoiceService $invoices,
    ) {
    }

    /**
     * Unit yang tersedia untuk isi keranjang, pada tanggal sewa bila sudah diisi.
     */
    public function stock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['required', 'string', CartStockService::ITEM_ID],
            'start_date' => ['nullable', 'required_with:end_date', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['nullable', 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        $stock = $this->stock->lookup($validated['ids'], $validated['start_date'] ?? null, $validated['end_date'] ?? null);

        return response()->json([
            'items' => (object) $stock['items'],
            'products' => (object) $stock['products'],
        ]);
    }

    /**
     * Cetak isi keranjang menjadi catatan sewa PDF (bukan invoice resmi).
     * SRS 4.3.5 & 6.1-h-4.
     */
    public function print(Request $request): Response
    {
        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'string', CartStockService::ITEM_ID],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.duration' => ['nullable', 'string', 'max:50'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'items.required' => 'Keranjang belum berisi item.',
            'items.min' => 'Keranjang belum berisi item.',
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh lebih awal dari hari ini.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $shortage = $this->stock->shortage(
            $validated['items'],
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null,
        );

        if ($shortage) {
            throw ValidationException::withMessages(['stock' => $shortage])->redirectTo(route('catalog.cart'));
        }

        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        // Jumlah hari sewa: hari yang sama dihitung 1 hari (SRS 6.1-h-3).
        $days = 1;
        if ($startDate && $endDate) {
            $days = max(1, (int) \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)));
        }

        $items = $this->pricedItems($validated['items']);
        $total = collect($items)->sum(fn (array $item) => $item['price'] * $item['qty'] * $days);
        $discount = $this->promoDiscount($items, $days);

        $filename = 'catatan-sewa-'.now()->format('Ymd-His').'.pdf';

        return $this->pdf->download('pdf.rental-note', [
            'shop' => $this->pdf->shopData(),
            'items' => $items,
            'discount' => $discount,
            'total' => $total - $discount,
            'customerName' => $validated['customer_name'] ?? null,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ], $filename);
    }

    /**
     * Nama dan harga diambil dari database, bukan dari kiriman browser. Barang yang
     * sudah tidak disewakan sudah ditolak oleh pemeriksaan stok.
     */
    private function pricedItems(array $items): array
    {
        $isCombo = fn (string $id) => str_starts_with($id, 'combo-');
        $ids = collect($items)->pluck('id');

        $combos = ComboPackage::findMany($ids->filter($isCombo)->map(fn ($id) => (int) substr($id, 6)))->keyBy('id');
        $products = Product::findMany($ids->reject($isCombo)->map(fn ($id) => (int) $id))->keyBy('id');

        return array_map(function (array $item) use ($isCombo, $combos, $products) {
            $isHalfDay = ($item['duration'] ?? null) === '12 Jam';
            $line = ['duration' => $isHalfDay ? '12 Jam' : '24 Jam', 'qty' => (int) $item['qty']];

            if ($isCombo($item['id'])) {
                $combo = $combos[(int) substr($item['id'], 6)];

                return $line + ['product_id' => null, 'name' => $combo->name, 'price' => (float) $combo->price];
            }

            $product = $products[(int) $item['id']];

            return $line + [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => Rental::dailyFee($product, $isHalfDay ? '12_jam' : '24_jam', 1),
            ];
        }, $items);
    }

    /**
     * Perkiraan potongan promo dengan aturan yang sama seperti invoice. Paket kombo
     * sudah berharga khusus, jadi tidak ikut dipotong.
     */
    private function promoDiscount(array $items, int $days): float
    {
        $rentals = collect($items)
            ->whereNotNull('product_id')
            ->map(fn (array $item) => new Rental([
                'product_id' => $item['product_id'],
                'rental_fee' => $item['price'] * $item['qty'] * $days,
            ]));

        return $this->invoices->promoDiscount($rentals)['amount'];
    }
}
