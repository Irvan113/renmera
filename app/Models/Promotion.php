<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'discount_percentage',
        'discount_fixed',
        'applicable_product_ids',
        'valid_from',
        'valid_until',
        'is_active',
    ];

    protected $casts = [
        'applicable_product_ids' => 'array',
        'discount_percentage' => 'decimal:2',
        'discount_fixed' => 'decimal:2',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Promo yang sedang berlaku (aktif dan berada dalam periode berlaku).
     * SRS 6.1-e-3.
     */
    public function scopeCurrentlyActive($query)
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', $now);
            });
    }

    /**
     * Satu peralatan hanya terhubung ke maksimal satu diskon yang sedang
     * berlaku (SRS 6.1-d-8). Bila applicable_product_ids kosong, promo
     * dianggap berlaku untuk semua alat.
     */
    public function appliesTo(?int $productId): bool
    {
        $ids = $this->applicable_product_ids;

        if (empty($ids)) {
            return true;
        }

        return $productId !== null && in_array($productId, array_map('intval', $ids), true);
    }
}
