<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** Ikon yang tidak terdaftar akan tampil sebagai tulisan, jadi diganti ikon kamera. */
    protected function icon(): Attribute
    {
        return Attribute::get(fn (?string $value) => in_array($value, config('icons'), true) ? $value : 'photo_camera');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
