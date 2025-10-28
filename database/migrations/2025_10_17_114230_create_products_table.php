<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->string('barcode', length: 100)->primary();
            $table->string('name', length: 100);
            $table->string('unit', length: 3);
            $table->foreignId('category_id')->constrained('categories')->onDelete('restrict');
            $table->decimal('stocks', 10, 2);
            $table->decimal('purchase_price', 17, 2);
            $table->decimal('sell_price', 17, 2);
            $table->string('image', length: 255)->nullable()->default('null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
