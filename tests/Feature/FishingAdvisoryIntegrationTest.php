<?php

namespace Tests\Feature;

use App\Services\FishingAdvisoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FishingAdvisoryIntegrationTest extends TestCase
{
    public function test_analitik_pasar_berdasarkan_transaksi_lunas(): void
    {
        // Tabel simulasi pada database SQLite testing.
        Schema::create('fish_species', function (Blueprint $table) {
            $table->string('species_id')->primary();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('catch_records', function (Blueprint $table) {
            $table->string('catch_id')->primary();
            $table->string('species_id');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->string('product_id')->primary();
            $table->string('catch_id');
            $table->decimal('price_per_kg', 12, 2);
            $table->decimal('stock_kg', 12, 2);
            $table->boolean('is_published');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->string('order_id')->primary();
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->string('order_item_id')->primary();
            $table->string('order_id');
            $table->string('product_id');
            $table->decimal('quantity_kg', 12, 2);
            $table->timestamps();
        });

        // Data spesies dan produk simulasi.
        $speciesId = '11111111-1111-4111-8111-111111111111';
        $catchId = '22222222-2222-4222-8222-222222222222';
        $productId = '33333333-3333-4333-8333-333333333333';

        DB::table('fish_species')->insert([
            'species_id' => $speciesId,
            'name' => 'Tuna Pengujian',
        ]);

        DB::table('catch_records')->insert([
            'catch_id' => $catchId,
            'species_id' => $speciesId,
        ]);

        DB::table('products')->insert([
            'product_id' => $productId,
            'catch_id' => $catchId,
            'price_per_kg' => 65000,
            'stock_kg' => 2,
            'is_published' => true,
            'created_at' => '2026-11-01 00:00:00',
        ]);

        // November: 10 kg terjual.
        // Desember: 20 kg terjual.
        // Pesanan belum dibayar tidak boleh dihitung.
        DB::table('orders')->insert([
            [
                'order_id' => 'order-november',
                'status' => 'lunas',
                'created_at' => '2026-11-15 00:00:00',
            ],
            [
                'order_id' => 'order-desember',
                'status' => 'lunas',
                'created_at' => '2026-12-10 00:00:00',
            ],
            [
                'order_id' => 'order-pending',
                'status' => 'menunggu_pembayaran',
                'created_at' => '2026-12-11 00:00:00',
            ],
        ]);

        DB::table('order_items')->insert([
            [
                'order_item_id' => 'item-november',
                'order_id' => 'order-november',
                'product_id' => $productId,
                'quantity_kg' => 10,
            ],
            [
                'order_item_id' => 'item-desember',
                'order_id' => 'order-desember',
                'product_id' => $productId,
                'quantity_kg' => 20,
            ],
            [
                'order_item_id' => 'item-pending',
                'order_id' => 'order-pending',
                'product_id' => $productId,
                'quantity_kg' => 100,
            ],
        ]);

        // Jalankan service untuk Desember 2026.
        $result = app(FishingAdvisoryService::class)
            ->marketSummary(2026, 12)
            ->first();

        // Verifikasi hasil analitik.
        $this->assertNotNull($result);

        $this->assertEquals(20, $result['sold_kg']);
        $this->assertEquals(10, $result['previous_sold_kg']);
        $this->assertEquals(2, $result['stock_kg']);
        $this->assertEquals(65000, $result['estimated_price_per_kg']);

        $this->assertSame('naik', $result['demand_trend']);
        $this->assertSame(
            'rekomendasi_tinggi',
            $result['priority_status']
        );

        // Estimasi 39 hari dari produk dibuat hingga pesanan dibuat.
        $this->assertEqualsWithDelta(
            39,
            $result['avg_absorption_days'],
            0.01
        );
    }
}
