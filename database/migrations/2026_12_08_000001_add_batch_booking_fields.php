<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking batch: satu transaksi dapat memuat beberapa alat sekaligus.
 * - rentals.quantity : jumlah unit yang dipinjam untuk baris tersebut.
 * - rentals.booking_code : pengelompokan baris dalam satu booking batch.
 * - invoices.booking_code : tautan invoice ke booking batch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(1)->after('duration_type');
            $table->string('booking_code')->nullable()->after('status')->index();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('booking_code')->nullable()->after('rental_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('booking_code');
        });

        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'booking_code']);
        });
    }
};
