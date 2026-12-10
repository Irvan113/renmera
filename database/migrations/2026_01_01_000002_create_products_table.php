<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('brand')->nullable();
            $table->string('model_code')->nullable(); // e.g. CG-CAM-FX3
            $table->text('specifications')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price_full_day', 12, 2)->default(0); // 24 jam / 1 hari
            $table->decimal('price_half_day', 12, 2)->default(0); // 12 jam / 1/2 hari
            $table->integer('total_stock')->default(1);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
