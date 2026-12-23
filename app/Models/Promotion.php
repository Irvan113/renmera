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
     * Promo tetap berlaku sampai akhir hari pada tanggal selesainya.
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
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', $now->copy()->startOfDay());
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

    /**
     * Promo aktif lain yang memakai alat dan periode yang sama. Tanggal selesai
     * masih dihitung berlaku; promo lama tanpa tanggal dianggap tidak berbatas.
     */
    public function findConflict(): ?self
    {
        return self::where('is_active', true)
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->id))
            ->orderBy('id')
            ->get()
            ->first(fn (self $other) => $this->overlapsPeriod($other) && $this->sharesProduct($other));
    }

    private function overlapsPeriod(self $other): bool
    {
        $startsBeforeEnd = fn (self $a, self $b) => ! $a->valid_from
            || ! $b->valid_until
            || $a->valid_from->toDateString() <= $b->valid_until->toDateString();

        return $startsBeforeEnd($this, $other) && $startsBeforeEnd($other, $this);
    }

    private function sharesProduct(self $other): bool
    {
        $ids = array_map('intval', $this->applicable_product_ids ?? []);
        $otherIds = array_map('intval', $other->applicable_product_ids ?? []);

        return $ids === [] || $otherIds === [] || array_intersect($ids, $otherIds) !== [];
    }
}
