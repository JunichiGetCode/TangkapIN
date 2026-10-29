<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('order_id')->primary();
            $table->foreignUuid('customer_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->decimal('total_amount', 15, 2);
            $table->text('shipping_address');
            $table->enum('status', ['menunggu_pembayaran', 'lunas', 'dikirim', 'batal'])->default('menunggu_pembayaran');
            $table->string('snap_token', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
