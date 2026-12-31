<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SRS 6.1-i-6 & 6.2-i-3: booking yang bentrok tidak disimpan, melainkan
 * dilaporkan untuk ditangani manual oleh Superadmin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_conflicts', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30);
            $table->foreignId('rental_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('borrower_id')->nullable()->constrained()->nullOnDelete();
            $table->string('borrower_name', 50);
            $table->string('borrower_whatsapp', 20)->nullable();
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->json('items');
            $table->string('status', 20)->default('baru')->index();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->string('resolution_note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_conflicts');
    }
};
