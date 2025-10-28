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
        Schema::create('transactions', function (Blueprint $table) {
            $table->string('invoice', length: 50)->primary();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('discount_percent', 12, 2);
            $table->decimal('discount_idr', 12, 2);
            $table->decimal('net_total', 17, 2);
            $table->decimal('payment_amount', 17, 2);
            $table->decimal('payment_change', 17, 2);
            $table->tinyInteger('payment_method');
            $table->string('payment_type', length: 50);
            $table->string('va_number', length: 50)->nullable()->default(null);
            $table->string('bank', length: 40)->nullable()->default(null);
            $table->string('status', length: 40);
            $table->timestamps();
        });

        Schema::create('temp_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice', length: 50);
            $table->string('barcode', length: 100);
            $table->decimal('purchase_price', 17, 2);
            $table->decimal('sell_price', 17, 2);
            $table->decimal('qty', 12, 2);
            $table->decimal('sub_total', 17, 2);
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->index(['invoice', 'user_id']);
        });

        Schema::create('transactions_detail', function (Blueprint $table) {
            $table->id();
            $table->string('invoice', 50);
            $table->string('barcode', 100);
            $table->decimal('purchase_price', 17, 2);
            $table->decimal('sell_price', 17, 2);
            $table->decimal('qty', 12, 2);
            $table->decimal('sub_total', 17, 2);
            $table->foreign('invoice')->references('invoice')->on('transactions')->onDelete('restrict');
            $table->foreign('barcode')->references('barcode')->on('products')->onDelete('restrict');
        });

        Schema::create('user_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('date')->index();
            $table->integer('total_transactions')->default(0);
            $table->decimal('total_sales', 17, 2)->default(0);
            $table->decimal('total_discounts', 17, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temp_transactions');
        Schema::dropIfExists('transactions_detail');
        Schema::dropIfExists('transactions');
    }
};
