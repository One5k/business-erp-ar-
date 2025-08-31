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
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['product', 'service'])->default('product'); // 'product' للمنتجات, 'service' للخدمات
            $table->decimal('purchase_price', 10, 2)->default(0.00); // سعر الشراء
            $table->decimal('sale_price', 10, 2)->default(0.00); // سعر البيع
            $table->integer('quantity')->default(0); // الكمية في المخزون
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};