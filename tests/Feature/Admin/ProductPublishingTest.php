<?php

namespace Tests\Feature\Admin;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPublishingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $nelayan;
    private FishSpecies $species;
    private CatchRecord $catch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->nelayan = User::factory()->create([
            'role' => 'nelayan',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->species = FishSpecies::create([
            'name' => 'Ikan Kakap Merah Uji',
            'description' => 'Kakap merah segar',
        ]);

        $this->catch = CatchRecord::create([
            'user_id' => $this->nelayan->user_id,
            'species_id' => $this->species->species_id,
            'weight_kg' => 50.0,
            'capture_date' => Carbon::today()->toDateString(),
        ]);
    }

    /**
     * TC-01: Admin dapat mengonversi data panen menjadi produk etalase dengan harga & stok valid
     */
    public function test_tc01_admin_can_convert_catch_to_product(): void
    {
        $response = $this->actingAs($this->admin)->post("/admin/data-panen/{$this->catch->catch_id}/jadikan-produk", [
            'price_per_kg' => 75000,
            'stock_kg' => 30.0,
            'is_published' => true,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', [
            'catch_id' => $this->catch->catch_id,
            'price_per_kg' => 75000,
            'stock_kg' => 30.0,
            'is_published' => true,
        ]);
    }

    /**
     * TC-02: BVA Batas Bawah Harga: Harga di bawah Rp 500 (Rp 400) ditolak (min:500)
     */
    public function test_tc02_price_below_500_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->post("/admin/data-panen/{$this->catch->catch_id}/jadikan-produk", [
            'price_per_kg' => 400,
            'stock_kg' => 10.0,
        ]);

        $response->assertSessionHasErrors('price_per_kg');
    }

    /**
     * TC-03: BVA Batas Atas Stok: Stok melebihi total tangkapan (60 kg > 50 kg) ditolak
     */
    public function test_tc03_stock_exceeding_catch_weight_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->post("/admin/data-panen/{$this->catch->catch_id}/jadikan-produk", [
            'price_per_kg' => 50000,
            'stock_kg' => 60.0, // melebihi catch 50.0 kg
        ]);

        $response->assertSessionHasErrors('stock_kg');
    }

    /**
     * TC-04: Admin berhasil mempublikasikan produk yang sudah berstatus draf
     */
    public function test_tc04_admin_can_publish_draft_product(): void
    {
        $product = Product::create([
            'catch_id' => $this->catch->catch_id,
            'price_per_kg' => 60000,
            'stock_kg' => 25.0,
            'is_published' => false,
        ]);

        $response = $this->actingAs($this->admin)->patch("/admin/data-panen/{$this->catch->catch_id}/publikasikan");

        $response->assertSessionHasNoErrors();
        $this->assertTrue((bool) $product->fresh()->is_published);
    }

    /**
     * TC-05: Admin berhasil membatalkan publikasi produk yang sedang tayang
     */
    public function test_tc05_admin_can_unpublish_product(): void
    {
        $product = Product::create([
            'catch_id' => $this->catch->catch_id,
            'price_per_kg' => 60000,
            'stock_kg' => 25.0,
            'is_published' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch("/admin/data-panen/{$this->catch->catch_id}/batalkan-publikasi");

        $response->assertSessionHasNoErrors();
        $this->assertFalse((bool) $product->fresh()->is_published);
    }
}
