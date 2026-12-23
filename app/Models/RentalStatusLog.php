<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalStatusLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_id',
        'product_id',
        'status',
        'note',
        'changed_by',
    ];

    protected $appends = ['status_label'];

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Booking (Menunggu ACC)',
            'active' => 'Disewa',
            'completed' => 'Selesai',
            'cancelled' => 'Batal',
            'replaced' => 'Diganti Alat Lain',
            default => ucfirst((string) $this->status),
        };
    }
}
