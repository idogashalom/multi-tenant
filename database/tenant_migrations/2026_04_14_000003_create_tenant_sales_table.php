<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the tenant sales table.
     *
     * This table tracks all sales (revenue transactions) conducted by the business.
     * Each sale references a product and stores the amount and date of the sale.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->datetime('sold_at');
            $table->timestamps();
        });
    }

    /**
     * Rollback the sales table.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
