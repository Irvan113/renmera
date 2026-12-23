<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan booking bentrok untuk Superadmin (SRS 6.1-i-6).
 */
class BookingConflict extends Model
{
    protected $fillable = [
        'source',
        'rental_id',
        'borrower_id',
        'borrower_name',
        'borrower_whatsapp',
        'start_date',
        'end_date',
        'items',
        'status',
        'reported_by',
        'resolved_by',
        'resolved_at',
        'resolution_note',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'resolved_at' => 'datetime',
        'items' => 'array',
    ];

    protected $appends = ['source_label'];

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'baru');
    }

    public function getSourceLabelAttribute(): string
    {
        return match ($this->source) {
            'booking' => 'Booking baru',
            'jadwal' => 'Ubah jadwal',
            'ganti_alat' => 'Ganti alat',
            'perpanjangan' => 'Perpanjangan',
            default => (string) $this->source,
        };
    }
}
