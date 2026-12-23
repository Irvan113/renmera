<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingConflict;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingConflictController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status') === 'selesai' ? 'selesai' : 'baru';

        $conflicts = BookingConflict::with(['rental:id,booking_code,product_id', 'reporter:id,name', 'resolver:id,name'])
            ->where('status', $status)
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Conflicts/Index', [
            'conflicts' => $conflicts,
            'status' => $status,
        ]);
    }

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
