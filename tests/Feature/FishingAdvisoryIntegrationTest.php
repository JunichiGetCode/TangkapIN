<?php

namespace Tests\Feature;

use App\Models\FishSpecies;
use App\Models\FishingAdvisory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FishingAdvisoryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $nelayan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-01-01 12:00:00'));
        config([
            'fishing_advisory.high_stock_kg' => 50,
            'fishing_advisory.low_stock_kg' => 10,
            'fishing_advisory.minimum_demand_kg' => 5,
        ]);

        $this->nelayan = User::factory()->create(['role' => 'nelayan']);
        $this->actingAs($this->nelayan);
    }

    public function test_stok_aktif_50_kg_dibatasi_tanpa_transaksi(): void
    {
        $tuna = FishSpecies::create(['name' => 'Tuna']);
        $tongkol = FishSpecies::create(['name' => 'Tongkol']);
        $this->publishCatch($tuna, 30);
        $this->publishCatch($tuna, 20);
        $this->publishCatch($tongkol, 49.99);
        $this->publishCatch($tongkol, 100)->update(['is_published' => false]);

        $this->assertDatabaseCount('orders', 0);

        $this->get('/nelayan/rekomendasi?year=2026&month=12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Nelayan/FishingAdvisory')
                ->where('hasData', true)
                ->has('recommendations.dibatasi', 1)
                ->where('recommendations.dibatasi.0.species.name', 'Tuna')
                ->where('recommendations.dibatasi.0.stock_kg', 50)
                ->where('recommendations.dibatasi.0.is_overstocked', true)
                ->where('recommendations.dibatasi.0.recommendation_reason', 'Stok ikan ini masih banyak.')
                ->where('recommendations.dibatasi.0.oldest_stock_age_days', 61)
                ->where('recommendations.dibatasi.0.demand_trend', null)
                ->where('recommendations.dibatasi.0.avg_absorption_days', null)
                ->where('recommendations.dibatasi.0.sustainability_status', null)
                ->where('recommendations.tinggi', [])
                ->has('unclassified', 1)
                ->where('unclassified.0.species.name', 'Tongkol')
                ->where('unclassified.0.stock_kg', 49.99)
                ->where('unclassified.0.priority_status', null)
                ->where('unclassified.0.recommendation_reason', 'Data permintaan ikan ini belum cukup.')
            );
    }

    public function test_stok_rendah_dengan_permintaan_tinggi_masuk_prioritas_tinggi(): void
    {
        $tuna = FishSpecies::create(['name' => 'Tuna']);
        $product = $this->publishCatch($tuna, 2);
        $this->recordSale($product, 10, '2026-11-15');
        $this->recordSale($product, 20, '2026-12-10');

        // Pesanan ini akan mengubah arah tren jika ikut dihitung sebagai penjualan.
        $this->recordSale($product, 100, '2026-11-16', 'menunggu_pembayaran');

        $this->get('/nelayan/rekomendasi?year=2026&month=12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('recommendations.tinggi', 1)
                ->where('recommendations.tinggi.0.species.name', 'Tuna')
                ->where('recommendations.tinggi.0.priority_status', 'rekomendasi_tinggi')
                ->where('recommendations.tinggi.0.recommendation_reason', 'Stok sedikit dan ikan ini masih diminati.')
                ->where('recommendations.tinggi.0.demand_trend', 'naik')
                ->where('recommendations.tinggi.0.estimated_price_per_kg', 65000)
                ->where('recommendations.tinggi.0.avg_absorption_days', 39)
            );
    }

    public function test_stok_moderat_dengan_permintaan_stabil_masuk_kategori_netral(): void
    {
        $tongkol = FishSpecies::create(['name' => 'Tongkol']);
        $product = $this->publishCatch($tongkol, 12);
        $this->recordSale($product, 20, '2026-11-15');
        $this->recordSale($product, 20, '2026-12-10');

        $this->get('/nelayan/rekomendasi?year=2026&month=12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('recommendations.netral', 1)
                ->where('recommendations.netral.0.species.name', 'Tongkol')
                ->where('recommendations.netral.0.priority_status', 'netral')
                ->where('recommendations.netral.0.recommendation_reason', 'Stok belum menumpuk dan masih ada permintaan.')
                ->where('recommendations.netral.0.demand_trend', 'stabil')
                ->where('recommendations.tinggi', [])
            );
    }

    public function test_pesanan_dikirim_tetap_dihitung_sebagai_permintaan(): void
    {
        $tuna = FishSpecies::create(['name' => 'Tuna']);
        $product = $this->publishCatch($tuna, 4);
        $this->recordSale($product, 10, '2026-11-15');
        $this->recordSale($product, 20, '2026-12-10', 'dikirim');

        $this->get('/nelayan/rekomendasi?year=2026&month=12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('recommendations.tinggi', 1)
                ->where('recommendations.tinggi.0.species.name', 'Tuna')
                ->where('recommendations.tinggi.0.demand_trend', 'naik')
                ->where('recommendations.tinggi.0.avg_absorption_days', 39)
            );
    }

    public function test_kartu_stok_berlebih_menawarkan_spesies_prioritas_tinggi_sebagai_alternatif(): void
    {
        $tuna = FishSpecies::create(['name' => 'Tuna']);
        $kakap = FishSpecies::create(['name' => 'Kakap']);
        $tongkol = FishSpecies::create(['name' => 'Tongkol']);
        $this->publishCatch($tuna, 60);
        $this->recordSale($this->publishCatch($kakap, 4), 20, '2026-12-10');
        $this->publishCatch($tongkol, 2);

        $this->get('/nelayan/rekomendasi?year=2026&month=12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recommendations.dibatasi.0.species.name', 'Tuna')
                ->where('recommendations.dibatasi.0.alternatives', ['Kakap'])
                ->where('recommendations.tinggi.0.species.name', 'Kakap')
                ->where('unclassified.0.species.name', 'Tongkol')
            );
    }

    public function test_filter_bulan_tahun_dan_zona_hanya_memuat_panduan_yang_sesuai(): void
    {
        $tuna = FishSpecies::create(['name' => 'Tuna']);
        $kakap = FishSpecies::create(['name' => 'Kakap']);
        $this->publishCatch($tuna, 4);
        $this->publishCatch($kakap, 4);

        $target = $this->recordAdvisory($tuna, ['fishing_zone' => 'Selat Sunda']);
        $this->recordAdvisory($kakap, ['fishing_zone' => 'Laut Jawa']);
        $this->recordAdvisory($tuna, ['period_month' => 11, 'fishing_zone' => 'Selat Sunda']);
        $this->recordAdvisory($kakap, ['period_month' => 11, 'fishing_zone' => 'Selat Bali']);
        $this->recordAdvisory($tuna, ['period_year' => 2025, 'fishing_zone' => 'Selat Sunda']);
        $this->recordAdvisory($kakap, ['period_year' => 2025, 'fishing_zone' => 'Laut Flores']);

        $this->get('/nelayan/rekomendasi?year=2026&month=12&zone=Selat%20Sunda')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters', ['month' => 12, 'year' => 2026, 'zone' => 'Selat Sunda'])
                ->where('availableZones', ['Laut Jawa', 'Selat Sunda'])
                ->has('recommendations.tinggi', 1)
                ->where('recommendations.tinggi.0.advisory_id', $target->advisory_id)
                ->where('recommendations.tinggi.0.fishing_zone', 'Selat Sunda')
                ->where('recommendations.tinggi.0.season_name', 'Musim Barat')
                ->where('recommendations.netral', [])
                ->where('recommendations.dibatasi', [])
                ->where('unclassified', [])
            );

        $this->getJson('/nelayan/rekomendasi?year=2026&month=12&zone=Selat%20Bali')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('zone');
    }

    public function test_waspada_dan_overfished_dibatasi_meski_data_pasar_mendukung(): void
    {
        foreach (['waspada' => 'Tuna', 'overfished' => 'Kakap'] as $status => $name) {
            $species = FishSpecies::create(['name' => $name]);
            $this->recordSale($this->publishCatch($species, 2), 20, '2026-12-10');
            $this->recordAdvisory($species, [
                'priority_status' => 'rekomendasi_tinggi',
                'sustainability_status' => $status,
            ]);
        }

        $response = $this->get('/nelayan/rekomendasi?year=2026&month=12');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('recommendations.tinggi', [])
            ->has('recommendations.dibatasi', 2)
        );

        $restricted = collect($response->inertiaProps('recommendations.dibatasi'))
            ->keyBy('sustainability_status');

        $this->assertSame(['Tuna', 'Kakap'], [
            $restricted['waspada']['species']['name'],
            $restricted['overfished']['species']['name'],
        ]);
        $this->assertSame(['dibatasi'], $restricted->pluck('priority_status')->unique()->values()->all());
        $this->assertSame([false], $restricted->pluck('is_overstocked')->unique()->values()->all());
        $this->assertSame(
            ['Batasi tangkapan agar populasi ikan ini bisa pulih.'],
            $restricted->pluck('recommendation_reason')->unique()->values()->all()
        );
    }

    public function test_pembersihan_label_hanya_di_lokal_dan_nilai_filter_tetap_asli(): void
    {
        $species = FishSpecies::create(['name' => '[UAT US34] Kakap']);
        $this->publishCatch($species, 4);
        $zone = 'UAT US34 - Selat Sunda';
        $this->recordAdvisory($species, ['fishing_zone' => $zone]);
        $url = route('nelayan.rekomendasi.index', ['month' => 12, 'year' => 2026, 'zone' => $zone]);

        foreach (['local' => true, 'production' => false] as $environment => $cleanLabels) {
            $this->app->instance('env', $environment);

            $this->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('cleanLocalLabels', $cleanLabels)
                    ->where('availableZones', [$zone])
                    ->where('filters.zone', $zone)
                    ->where('recommendations.tinggi.0.species.name', '[UAT US34] Kakap')
                    ->where('recommendations.tinggi.0.fishing_zone', $zone)
                );
        }
    }

    public function test_parameter_bulan_15_ditolak(): void
    {
        $this->getJson('/nelayan/rekomendasi?year=2026&month=15')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('month');

        $this->from('/nelayan/rekomendasi?year=2026&month=12')
            ->get('/nelayan/rekomendasi?year=2026&month=15')
            ->assertRedirect('/nelayan/rekomendasi?year=2026&month=12')
            ->assertSessionHasErrors('month');
    }

    public function test_tanpa_data_halaman_menerima_state_kosong(): void
    {
        FishSpecies::create(['name' => 'Tuna']);

        $this->get('/nelayan/rekomendasi?year=2026&month=12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Nelayan/FishingAdvisory')
                ->where('hasData', false)
                ->where('recommendations', ['tinggi' => [], 'netral' => [], 'dibatasi' => []])
                ->where('unclassified', [])
                ->where('availableZones', [])
            );
    }

    private function publishCatch(FishSpecies $species, float $stockKg): Product
    {
        $catch = $this->nelayan->catchRecords()->create([
            'species_id' => $species->species_id,
            'weight_kg' => $stockKg,
            'capture_date' => '2026-11-01',
        ]);

        $product = $catch->product()->make([
            'stock_kg' => $stockKg,
            'price_per_kg' => 65000,
            'is_published' => true,
        ]);
        $product->created_at = '2026-11-01 00:00:00';
        $product->save();

        return $product;
    }

    private function recordSale(Product $product, float $quantity, string $date, string $status = 'lunas'): void
    {
        $total = $quantity * (float) $product->price_per_kg;
        $order = new Order([
            'customer_id' => User::factory()->create(['role' => 'customer'])->user_id,
            'total_amount' => $total,
            'shipping_address' => 'Alamat pengujian',
            'status' => $status,
        ]);
        $order->created_at = $date . ' 00:00:00';
        $order->save();

        $order->items()->create([
            'product_id' => $product->product_id,
            'quantity_kg' => $quantity,
            'subtotal' => $total,
        ]);
    }

    private function recordAdvisory(FishSpecies $species, array $attributes = []): FishingAdvisory
    {
        return $species->fishingAdvisories()->create($attributes + [
            'period_month' => 12,
            'period_year' => 2026,
            'season_name' => 'Musim Barat',
            'demand_trend' => 'naik',
            'estimated_price_per_kg' => 65000,
            'avg_absorption_days' => 2,
            'sustainability_status' => 'aman',
        ]);
    }
}
