<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Extension extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_id',
        'old_end_date',
        'new_end_date',
        'requested_at',
        'status',
        'extension_fee',
        'notes',
        'requested_by',
        'approved_by',
        'decided_at',
    ];

    protected $casts = [
        'old_end_date' => 'datetime',
        'new_end_date' => 'datetime',
        'requested_at' => 'datetime',
        'decided_at' => 'datetime',
        'extension_fee' => 'decimal:2',
    ];

    protected $appends = ['status_label', 'additional_days'];

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Label status yang ramah untuk ditampilkan di UI.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'diajukan' => 'Diajukan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Jumlah hari tambahan dari perpanjangan.
     */
    public function getAdditionalDaysAttribute(): int
    {
        if (! $this->old_end_date || ! $this->new_end_date) {
            return 0;
        }

        return self::extraDays($this->old_end_date, $this->new_end_date);
    }

    /**
     * Hari tambahan dihitung dari tanggal kalender, sama seperti biaya sewa.
     */
    public static function extraDays($oldEnd, $newEnd): int
    {
        $oldEnd = Carbon::parse($oldEnd)->startOfDay();
        $newEnd = Carbon::parse($newEnd)->startOfDay();

        return max(0, (int) round($oldEnd->diffInDays($newEnd)));
    }
}
