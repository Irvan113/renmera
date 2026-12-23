<?php

namespace App\Http\Controllers;

use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CartController extends Controller
{
    public function __construct(private readonly PdfService $pdf)
    {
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
            'discount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.duration' => ['nullable', 'string', 'max:50'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'items.required' => 'Keranjang belum berisi item.',
            'items.min' => 'Keranjang belum berisi item.',
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh lebih awal dari hari ini.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $items = collect($validated['items'])->map(function (array $item) {
            return [
                'name' => trim($item['name']),
                'duration' => $item['duration'] ?? '24 Jam',
                'price' => (float) $item['price'],
                'qty' => (int) $item['qty'],
            ];
        })->all();

        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        // Jumlah hari sewa: hari yang sama dihitung 1 hari (SRS 6.1-h-3).
        $days = 1;
        if ($startDate && $endDate) {
            $days = max(1, (int) \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)));
        }

        $total = collect($items)->sum(fn (array $item) => $item['price'] * $item['qty'] * $days);

        $discount = min($total, (float) ($validated['discount'] ?? 0));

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
}
