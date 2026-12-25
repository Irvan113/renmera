<?php

namespace App\Models;

use App\Support\ImageOptimizer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComboPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'badge',
        'description',
        'price',
        'image_path',
        'product_ids',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'product_ids' => 'array',
        'is_active' => 'boolean',
    ];

    protected $appends = ['thumb_path'];

    /** Kategori katalog yang menampilkan paket kombo, bukan alat satuan. */
    public const CATEGORY_SLUGS = ['paket-combo', 'paket-kombo'];

    /** Foto versi kecil untuk kartu paket dan keranjang. */
    protected function thumbPath(): Attribute
    {
        return Attribute::get(fn () => ImageOptimizer::small($this->image_path));
    }

    /**
     * ID alat di dalam paket, tanpa duplikat.
     *
     * @return array<int, int>
     */
    public function productIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->product_ids ?? [])));
    }

    public function getProductsAttribute()
    {
        if (empty($this->product_ids)) {
            return collect();
        }
        return Product::whereIn('id', $this->product_ids)->with('primaryImage')->get();
    }
}
