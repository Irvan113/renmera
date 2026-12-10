<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyelarasan dengan SRS Bab 6:
 * - 6.1-e-2: besaran diskon mendukung 2 angka di belakang koma.
 * - 6.1-e-3: periode diskon terdiri dari tanggal mulai dan tanggal selesai.
 * - 6.1-i-4: setiap booking mencatat admin pembuatnya.
 * - 6.1-i-5: setiap perubahan status alat dicatat pada riwayat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->decimal('discount_percentage', 5, 2)->default(0)->change();
            $table->dateTime('valid_from')->nullable()->after('discount_fixed');
        });

        Schema::table('rentals', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('status')
                ->constrained('users')->nullOnDelete();
        });

        Schema::create('rental_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->string('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_status_logs');

        Schema::table('rentals', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn('created_by');
        });

        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn('valid_from');
            $table->integer('discount_percentage')->default(0)->change();
        });
    }
};
