<?php

namespace App\Models;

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

    public function getProductsAttribute()
    {
        if (empty($this->product_ids)) {
            return collect();
        }
        return Product::whereIn('id', $this->product_ids)->with('primaryImage')->get();
    }
}
