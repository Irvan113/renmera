<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Borrower extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'whatsapp_number',
        'email',
        'address',
        'selfie_path',
        'ktp_path',
        'is_verified',
        'completed_rentals_count',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'completed_rentals_count' => 'integer',
    ];

    /**
     * URL pratinjau foto privat. Ditambahkan sebagai properti baru agar
     * nilai asli selfie_path/ktp_path (dipakai form edit) tidak berubah.
     */
    protected $appends = ['selfie_preview_url', 'ktp_preview_url'];

    /**
     * Peminjam dengan nomor WhatsApp yang sama. Awalan 08 dan 628 adalah nomor
     * yang sama, jadi keduanya dicari.
     */
    public function scopeSameWhatsapp($query, string $number)
    {
        $local = preg_replace('/^(62|0)/', '', $number);

        return $query->whereIn('whatsapp_number', ['0'.$local, '62'.$local]);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function activeRentals(): HasMany
    {
        return $this->hasMany(Rental::class)->where('status', 'active');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function getSelfiePreviewUrlAttribute(): ?string
    {
        return $this->previewUrl('selfie_path', 'selfie');
    }

    public function getKtpPreviewUrlAttribute(): ?string
    {
        return $this->previewUrl('ktp_path', 'ktp');
    }

    /**
     * Foto privat disajikan lewat route ber-autentikasi, bukan URL /storage publik.
     */
    private function previewUrl(string $column, string $type): ?string
    {
        $value = $this->getRawOriginal($column);

        if (! $value) {
            return null;
        }

        $value = trim($value);

        // Data lama yang masih berupa URL publik dibiarkan agar tetap tampil.
        if (preg_match('#^https?://#i', $value) || str_starts_with($value, '/storage/') || str_starts_with($value, '/images/')) {
            return $value;
        }

        if (! $this->exists) {
            return null;
        }

        return route('admin.borrowers.photo', [
            'borrower' => $this->getKey(),
            'type' => $type,
        ]);
    }
}
