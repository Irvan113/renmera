<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Extension;
use App\Models\Rental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExtensionController extends Controller
{
    /**
     * Ajukan perpanjangan peminjaman.
     * SRS 6.1-j & 6.2-j: hanya untuk peminjaman berjalan, tanggal baru harus
     * lebih akhir, dan diajukan paling lambat H-1 sebelum tanggal selesai lama.
     */
    public function store(Request $request, Rental $rental): RedirectResponse
    {
        $validated = $request->validate([
            'new_end_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'new_end_date.required' => 'Tanggal selesai baru wajib diisi.',
        ]);

        if ($rental->status !== 'active') {
            return back()->with('error', 'Perpanjangan hanya dapat diajukan pada peminjaman yang sedang berjalan.');
        }

        $oldEnd = $rental->end_date;
        $newEnd = \Carbon\Carbon::parse($validated['new_end_date']);

        if ($newEnd->lessThanOrEqualTo($oldEnd)) {
            return back()->with('error', 'Tanggal selesai baru harus lebih akhir daripada tanggal selesai saat ini.');
        }

        // Batas pengajuan: paling lambat H-1 sebelum tanggal selesai lama.
        $deadline = $oldEnd->copy()->subDay();

        if (now()->greaterThan($deadline)) {
            return back()->with('error', 'Pengajuan perpanjangan melewati batas H-1. Perpanjangan ini ditangani manual oleh Superadmin.');
        }

        // Biaya tambahan dihitung otomatis dari jumlah hari tambahan.
        $additionalDays = max(0, (int) $oldEnd->diffInDays($newEnd));
        $dailyRate = (float) $rental->rental_fee;
        $extensionFee = $additionalDays * $dailyRate;

        Extension::create([
            'rental_id' => $rental->id,
            'old_end_date' => $oldEnd,
            'new_end_date' => $newEnd,
            'requested_at' => now(),
            'status' => 'diajukan',
            'extension_fee' => $extensionFee,
            'notes' => $validated['notes'] ?? '',
            'requested_by' => auth()->id(),
        ]);

        return back()->with('success', "Pengajuan perpanjangan {$additionalDays} hari berhasil dicatat dan menunggu persetujuan.");
    }

    /**
     * Setujui pengajuan: tanggal selesai peminjaman ikut diperbarui.
     */
    public function approve(Extension $extension): RedirectResponse
    {
        if ($extension->status !== 'diajukan') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($extension) {
            $extension->update([
                'status' => 'disetujui',
                'approved_by' => auth()->id(),
                'decided_at' => now(),
            ]);

            $extension->rental->update([
                'end_date' => $extension->new_end_date,
            ]);
        });

        return back()->with('success', "Perpanjangan disetujui. Tanggal selesai diperbarui menjadi {$extension->new_end_date->format('d-m-Y H:i')}.");
    }

    /**
     * Tolak pengajuan perpanjangan.
     */
    public function reject(Extension $extension): RedirectResponse
    {
        if ($extension->status !== 'diajukan') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $extension->update([
            'status' => 'ditolak',
            'approved_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan perpanjangan ditolak.');
    }
}
