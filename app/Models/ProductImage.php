<?php

namespace App\Models;

use App\Support\ImageOptimizer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'image_path',
        'caption',
        'is_primary',
        'sort_order',
    ];

    protected $appends = ['thumb_path'];

    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** Foto versi kecil untuk kartu, keranjang, dan thumbnail. */
    protected function thumbPath(): Attribute
    {
        return Attribute::get(fn () => ImageOptimizer::small($this->image_path));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
