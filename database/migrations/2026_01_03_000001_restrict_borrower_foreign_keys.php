<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SRS 4.5.1 & 6.2-g-5:
 * - Riwayat peminjaman dan invoice tidak boleh hilang saat data peminjam dihapus.
 * - Peminjam yang masih punya booking aktif tidak boleh dihapus.
 *
 * Karena itu relasi borrower -> rentals/invoices diubah dari CASCADE menjadi
 * RESTRICT. Penghapusan tetap diblokir di controller dengan pesan yang ramah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropForeign(['borrower_id']);
            $table->foreign('borrower_id')->references('id')->on('borrowers')->restrictOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['borrower_id']);
            $table->foreign('borrower_id')->references('id')->on('borrowers')->restrictOnDelete();
        });

        // Alat yang sudah punya riwayat sewa juga tidak boleh dihapus begitu saja.
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropForeign(['borrower_id']);
            $table->foreign('borrower_id')->references('id')->on('borrowers')->cascadeOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['borrower_id']);
            $table->foreign('borrower_id')->references('id')->on('borrowers')->cascadeOnDelete();
        });
    }
};
