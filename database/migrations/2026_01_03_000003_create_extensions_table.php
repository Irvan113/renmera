<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SRS 4.5.1 & 6.1-j: tabel extensions menyimpan pengajuan perpanjangan
 * peminjaman beserta tanggal selesai lama, tanggal selesai baru, tanggal
 * pengajuan, dan status persetujuan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->cascadeOnDelete();
            $table->dateTime('old_end_date');
            $table->dateTime('new_end_date');
            $table->dateTime('requested_at');
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
            $table->decimal('extension_fee', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();

            $table->index(['rental_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extensions');
    }
};
