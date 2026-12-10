<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrowers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // wajib
            $table->string('whatsapp_number'); // wajib
            $table->string('email'); // wajib
            $table->text('address'); // wajib
            $table->string('selfie_path'); // wajib
            $table->string('ktp_path'); // wajib
            $table->boolean('is_verified')->default(true);
            $table->integer('completed_rentals_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrowers');
    }
};
