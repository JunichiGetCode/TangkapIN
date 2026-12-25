<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FishingAdvisoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FishingAdvisoryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_analitik_pasar_berdasarkan_transaksi_lunas(): void
    {
        $nelayan = User::factory()->create([
            'role' => 'nelayan',
            'status' => 'active',
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
        ]);

        // Data spesies dan produk simulasi pada skema database nyata.
        $speciesId = '11111111-1111-4111-8111-111111111111';
        $catchId = '22222222-2222-4222-8222-222222222222';
        $productId = '33333333-3333-4333-8333-333333333333';

        DB::table('fish_species')->insert([
            'species_id' => $speciesId,
            'name' => 'Tuna Pengujian',
            'created_at' => '2026-11-01 00:00:00',
            'updated_at' => '2026-11-01 00:00:00',
        ]);

        DB::table('catch_records')->insert([
            'catch_id' => $catchId,
            'user_id' => $nelayan->user_id,
            'species_id' => $speciesId,
            'weight_kg' => 50,
            'capture_date' => '2026-11-01',
            'created_at' => '2026-11-01 00:00:00',
            'updated_at' => '2026-11-01 00:00:00',
        ]);

        DB::table('products')->insert([
            'product_id' => $productId,
            'catch_id' => $catchId,
            'price_per_kg' => 65000,
            'stock_kg' => 2,
            'is_published' => true,
            'created_at' => '2026-11-01 00:00:00',
            'updated_at' => '2026-11-01 00:00:00',
        ]);

        // November: 10 kg terjual.
        // Desember: 20 kg terjual.
        // Pesanan belum dibayar tidak boleh dihitung.
        DB::table('orders')->insert([
            [
                'order_id' => '44444444-4444-4444-8444-444444444401',
                'customer_id' => $customer->user_id,
                'total_amount' => 650000,
                'shipping_address' => 'Jl. Pelabuhan No. 1',
                'status' => 'lunas',
                'created_at' => '2026-11-15 00:00:00',
                'updated_at' => '2026-11-15 00:00:00',
            ],
            [
                'order_id' => '44444444-4444-4444-8444-444444444402',
                'customer_id' => $customer->user_id,
                'total_amount' => 1300000,
                'shipping_address' => 'Jl. Pelabuhan No. 2',
                'status' => 'lunas',
                'created_at' => '2026-12-10 00:00:00',
                'updated_at' => '2026-12-10 00:00:00',
            ],
            [
                'order_id' => '44444444-4444-4444-8444-444444444403',
                'customer_id' => $customer->user_id,
                'total_amount' => 6500000,
                'shipping_address' => 'Jl. Pelabuhan No. 3',
                'status' => 'menunggu_pembayaran',
                'created_at' => '2026-12-11 00:00:00',
                'updated_at' => '2026-12-11 00:00:00',
            ],
        ]);

        DB::table('order_items')->insert([
            [
                'order_item_id' => '55555555-5555-4555-8555-555555555501',
                'order_id' => '44444444-4444-4444-8444-444444444401',
                'product_id' => $productId,
                'quantity_kg' => 10,
                'subtotal' => 650000,
                'created_at' => '2026-11-15 00:00:00',
                'updated_at' => '2026-11-15 00:00:00',
            ],
            [
                'order_item_id' => '55555555-5555-4555-8555-555555555502',
                'order_id' => '44444444-4444-4444-8444-444444444402',
                'product_id' => $productId,
                'quantity_kg' => 20,
                'subtotal' => 1300000,
                'created_at' => '2026-12-10 00:00:00',
                'updated_at' => '2026-12-10 00:00:00',
            ],
            [
                'order_item_id' => '55555555-5555-4555-8555-555555555503',
                'order_id' => '44444444-4444-4444-8444-444444444403',
                'product_id' => $productId,
                'quantity_kg' => 100,
                'subtotal' => 6500000,
                'created_at' => '2026-12-11 00:00:00',
                'updated_at' => '2026-12-11 00:00:00',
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
