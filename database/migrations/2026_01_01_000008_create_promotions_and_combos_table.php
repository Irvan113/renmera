<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Promosi diskon (ditampilkan di katalog bagian detail barang)
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('discount_percentage')->default(0);
            $table->decimal('discount_fixed', 12, 2)->default(0);
            $table->json('applicable_product_ids')->nullable(); // null means all
            $table->dateTime('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Paket kombo (hanya muncul di katalog jika ada alat yang dipaketkan)
        Schema::create('combo_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('badge')->nullable(); // e.g. "Hemat 30%"
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('image_path')->nullable();
            $table->json('product_ids')->nullable(); // Daftar ID alat gabungan
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_packages');
        Schema::dropIfExists('promotions');
    }
};
