<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingConflict;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingConflictController extends Controller
{
    /**
     * Tandai bentrok sudah ditangani. Booking terkait tetap diubah sendiri oleh
     * Superadmin di menu booking.
     */
    public function resolve(Request $request, BookingConflict $conflict): RedirectResponse
    {
        $validated = $request->validate([
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($conflict->status === 'selesai') {
            return back()->with('error', 'Laporan ini sudah ditandai selesai.');
        }

        $conflict->update([
            'status' => 'selesai',
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
            'resolution_note' => $validated['resolution_note'] ?? null,
        ]);

        return back()->with('success', 'Laporan bentrok ditandai selesai.');
    }
}
