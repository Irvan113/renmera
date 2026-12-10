<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SRS 6.1-k: invoice memuat nama penerima dan nama pembuat.
 * Keduanya dilengkapi agar PDF invoice sesuai ketentuan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('recipient_name')->nullable()->after('borrower_id');
            $table->foreignId('created_by')->nullable()->after('recipient_name')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['recipient_name', 'created_by']);
        });
    }
};
