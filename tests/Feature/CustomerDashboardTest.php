<?php

namespace Tests\Feature;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Product $productKakap;
    private Product $productUdang;
    private Product $productCumi;
    private Product $productRajungan;

    protected function setUp(): void
    {
        parent::setUp();

        $nelayan = User::factory()->create([
            'name' => 'Pak Nelayan',
            'role' => 'nelayan',
            'status' => 'active',
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Qwerty',
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $kakap = FishSpecies::create(['name' => 'Ikan Kakap Merah', 'description' => 'Segar']);
        $udang = FishSpecies::create(['name' => 'Udang Windu', 'description' => 'Segar']);
        $cumi = FishSpecies::create(['name' => 'Cumi Segar', 'description' => 'Segar']);
        $rajungan = FishSpecies::create(['name' => 'Rajungan', 'description' => 'Segar']);

        $this->productKakap = Product::create([
            'catch_id' => CatchRecord::create([
                'user_id' => $nelayan->user_id,
                'species_id' => $kakap->species_id,
                'weight_kg' => 30,
                'capture_date' => '2025-01-25',
            ])->catch_id,
            'price_per_kg' => 85000,
            'stock_kg' => 15,
            'is_published' => true,
        ]);

        $this->productUdang = Product::create([
            'catch_id' => CatchRecord::create([
                'user_id' => $nelayan->user_id,
                'species_id' => $udang->species_id,
                'weight_kg' => 25,
                'capture_date' => '2025-01-28',
            ])->catch_id,
            'price_per_kg' => 110000,
            'stock_kg' => 0,
            'is_published' => true,
        ]);

        $this->productCumi = Product::create([
            'catch_id' => CatchRecord::create([
                'user_id' => $nelayan->user_id,
                'species_id' => $cumi->species_id,
                'weight_kg' => 20,
                'capture_date' => '2025-01-27',
            ])->catch_id,
            'price_per_kg' => 78000,
            'stock_kg' => 12,
            'is_published' => true,
        ]);

        $this->productRajungan = Product::create([
            'catch_id' => CatchRecord::create([
                'user_id' => $nelayan->user_id,
                'species_id' => $rajungan->species_id,
                'weight_kg' => 18,
                'capture_date' => '2025-01-26',
            ])->catch_id,
            'price_per_kg' => 95000,
            'stock_kg' => 8,
            'is_published' => true,
        ]);
    }

    public function test_dashboard_route_redirects_customer_to_beranda(): void
    {
        $response = $this->actingAs($this->customer)->get('/dashboard');

        $response->assertRedirect(route('customer.beranda', absolute: false));
    }

    public function test_customer_beranda_renders_hero_categories_products_with_images_and_cart(): void
    {
        $response = $this->actingAs($this->customer)->get('/beranda');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Dashboard')
            ->where('heroImageUrl', '/images/seafood/hero-seafood.jpg')
            ->has('categories', 4)
            ->has('products', 4)
            // Ordered newest capture_date first: Udang (2025-01-28) -> Cumi (27) -> Rajungan (26) -> Kakap (25)
            ->where('products.0.species_name', 'Udang Windu')
            ->where('products.0.category_key', 'udang-lobster')
            ->where('products.0.image_url', '/images/seafood/udang-windu.jpg')
            ->where('products.1.species_name', 'Cumi Segar')
            ->where('products.1.category_key', 'kerang-cumi')
            ->where('products.1.image_url', '/images/seafood/cumi-segar.jpg')
            ->where('products.2.species_name', 'Rajungan')
            ->where('products.2.category_key', 'kepiting-rajungan')
            ->where('products.2.image_url', '/images/seafood/rajungan.jpg')
            ->where('products.3.species_name', 'Ikan Kakap Merah')
            ->where('products.3.category_key', 'ikan')
            ->where('products.3.image_url', '/images/seafood/kakap-merah.jpg')
            ->where('cart.isEmpty', true)
        );
    }

    public function test_katalog_also_exposes_product_images_and_categories(): void
    {
        $response = $this->actingAs($this->customer)->get('/katalog');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Katalog')
            ->has('products', 4)
            ->where('products.0.image_url', '/images/seafood/kakap-merah.jpg')
            ->where('products.0.category_label', 'Ikan')
        );
    }

    public function test_adding_product_to_cart_updates_beranda_cart_panel(): void
    {
        $this->actingAs($this->customer)
            ->post('/cart/items', [
                'product_id' => $this->productKakap->product_id,
                'quantity_kg' => 2,
            ])
            ->assertRedirect();

        $response = $this->actingAs($this->customer)->get('/beranda');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Dashboard')
            ->where('cartItemCount', 1)
            ->where('cart.isEmpty', false)
            ->where('cart.summary.item_count', 1)
            ->where('cart.summary.total_weight_kg', 2)
            ->where('cart.summary.total_price', 170000)
        );
    }

    public function test_all_seeded_species_image_files_exist_in_public_directory(): void
    {
        $speciesNames = [
            'Ikan Tuna Sirip Kuning',
            'Ikan Tongkol',
            'Ikan Cakalang',
            'Ikan Kakap Merah',
            'Ikan Kembung',
            'Udang Windu',
            'Rajungan',
            'Cumi Segar',
            'Kerapu Macan',
            'Lobster Pasir',
        ];

        $this->assertFileExists(public_path('images/seafood/hero-seafood.jpg'));

        foreach ($speciesNames as $name) {
            $url = Product::resolveSpeciesImageUrl($name);
            $fullPath = public_path(ltrim($url, '/'));
            $this->assertFileExists($fullPath, "Missing image for {$name} at {$fullPath}");
        }
    }

    public function test_admin_can_upload_species_image_and_customer_beranda_uses_it(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Admin Test',
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $species = $this->productKakap->catchRecord->species;
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'kakap-custom.jpg',
            file_get_contents(public_path('images/seafood/kakap-merah.jpg'))
        );

        $response = $this->actingAs($admin)->put(
            route('admin.master-data.spesies.update', $species->species_id),
            [
                'name' => $species->name,
                'description' => 'Kakap dengan foto custom admin',
                'image' => $file,
            ]
        );

        $response->assertRedirect(route('admin.master-data.spesies'));

        $species->refresh();
        $this->assertNotNull($species->image_path);
        $this->assertStringStartsWith('species/', $species->image_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($species->image_path);

        $expectedUrl = '/storage/' . $species->image_path;

        $berandaResponse = $this->actingAs($this->customer)->get('/beranda');
        $berandaResponse->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Dashboard')
            ->where('products.3.species_name', 'Ikan Kakap Merah')
            ->where('products.3.image_url', $expectedUrl)
        );
    }
}
