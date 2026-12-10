<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
