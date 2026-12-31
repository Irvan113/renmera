<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Rental extends Model
{
    use HasFactory;

    /**
     * Nilai enum internal tetap dipertahankan agar tampilan panel tidak berubah.
     * Pemetaan ke istilah SRS 6.1-i-4:
     *   pending   = booking (menunggu ACC)
     *   active    = disewa
     *   completed = selesai
     *   cancelled = batal
     */
    public const STATUS_SRS_MAP = [
        'pending' => 'booking',
        'active' => 'disewa',
        'completed' => 'selesai',
        'cancelled' => 'batal',
    ];

    protected $fillable = [
        'product_id',
        'borrower_id',
        'start_date',
        'end_date',
        'duration_type',
        'quantity',
        'rental_fee',
        'status',
        'booking_code',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'quantity' => 'integer',
        'rental_fee' => 'decimal:2',
    ];

    protected $appends = ['status_label', 'status_srs'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(Extension::class)->latest('requested_at');
    }

    /**
     * Admin yang membuat booking (SRS 6.1-i-4).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Riwayat perubahan status alat (SRS 6.1-i-5).
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(RentalStatusLog::class)->latest();
    }

    /**
     * Scope for automatically filtering out expired rentals from the active equipment list
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where('end_date', '>=', now());
    }

    /**
     * Peminjaman yang memakai stok pada rentang tanggal tertentu. Alat yang
     * terlambat dikembalikan tetap memakai stok sampai ditandai selesai
     * (SRS 6.1-i-5).
     */
    public function scopeOccupying($query, $start, $end)
    {
        return $query->whereIn('status', ['pending', 'active'])
            ->where('start_date', '<', $end)
            ->where(function ($q) use ($start) {
                $q->where('end_date', '>', $start)
                    ->orWhere(function ($late) {
                        $late->where('status', 'active')->where('end_date', '<', now());
                    });
            });
    }

    /**
     * Pastikan stok alat cukup pada rentang tanggal tertentu, tanpa menghitung
     * peminjaman yang sedang diubah. Baris alat dikunci agar dua permintaan
     * bersamaan tidak lolos bersama, jadi panggil di dalam DB::transaction().
     */
    public function hasStockFor($start, $end): bool
    {
        $product = Product::whereKey($this->product_id)->lockForUpdate()->firstOrFail();

        return self::bookedUnits($product->id, $start, $end, $this->id) + max(1, (int) $this->quantity) <= $product->total_stock;
    }

    /**
     * Unit terbanyak yang terpakai pada satu waktu di dalam rentang tanggal.
     */
    public static function bookedUnits(int $productId, $start, $end, ?int $exceptId = null): int
    {
        $start = Carbon::parse($start);

        return self::peakUnits(
            self::where('product_id', $productId)
                ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
                ->occupying($start, Carbon::parse($end))
                ->get(),
            $start,
        );
    }

    /**
     * Pemakaian tertinggi pada satu waktu sejak $start. Booking yang berurutan
     * tidak dijumlahkan karena memakai unit yang sama secara bergantian.
     * Pemakaian hanya bisa naik saat sebuah booking mulai, jadi cukup titik itu
     * yang diperiksa.
     *
     * @param  Collection<int, Rental>  $rentals  Hasil scope occupying()
     */
    public static function peakUnits(Collection $rentals, $start): int
    {
        $start = Carbon::parse($start);

        return (int) $rentals
            ->map(fn (Rental $rental) => $rental->start_date->max($start))
            ->map(fn (Carbon $time) => $rentals
                ->filter(fn (Rental $rental) => $rental->usesStockAt($time))
                ->sum('quantity'))
            ->max();
    }

    /**
     * Alat belum dikembalikan padahal tanggal selesainya sudah lewat.
     */
    public function isLate(): bool
    {
        return $this->status === 'active' && $this->end_date->isPast();
    }

    private function usesStockAt(Carbon $time): bool
    {
        return $this->start_date->lessThanOrEqualTo($time)
            && ($this->isLate() || $this->end_date->greaterThan($time) || $this->start_date->equalTo($time));
    }

    /**
     * Booking yang pernah di-ACC, termasuk yang kemudian selesai atau dibatalkan.
     */
    public function wasApproved(): bool
    {
        return in_array($this->status, ['active', 'completed'], true)
            || $this->statusLogs()->where('status', 'active')->exists();
    }

    /**
     * Jumlah hari sewa berdasarkan tanggal, sama dengan hitungan di keranjang:
     * hari yang sama dihitung 1 hari.
     */
    public static function rentalDays($start, $end): int
    {
        $start = Carbon::parse($start)->startOfDay();
        $end = Carbon::parse($end)->startOfDay();

        return max(1, (int) round($start->diffInDays($end)));
    }

    /**
     * Tarif per hari untuk seluruh unit pada satu baris peminjaman.
     */
    public static function dailyFee(Product $product, ?string $durationType, int $quantity): float
    {
        $unitPrice = (float) ($durationType === '12_jam'
            ? $product->price_half_day
            : $product->price_full_day);

        return $unitPrice * max(1, $quantity);
    }

    /**
     * Scope untuk peminjaman yang menunggu persetujuan admin.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Label status yang ramah untuk ditampilkan di UI.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu ACC',
            'active' => 'Sedang Dipinjam',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Status dalam istilah SRS (booking/disewa/selesai/batal).
     */
    public function getStatusSrsAttribute(): string
    {
        return self::STATUS_SRS_MAP[$this->status] ?? (string) $this->status;
    }

    /**
     * Catat perubahan status alat ke riwayat.
     */
    public function logStatus(string $status, ?string $note = null): void
    {
        $this->statusLogs()->create([
            'product_id' => $this->product_id,
            'status' => $status,
            'note' => $note,
            'changed_by' => auth()->id(),
        ]);
    }
}
