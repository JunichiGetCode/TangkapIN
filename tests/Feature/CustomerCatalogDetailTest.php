<?php

namespace Tests\Feature;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerCatalogDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_returns_real_species_description_freshness_and_nelayan_name(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
        ]);

        $nelayan = User::factory()->create([
            'name' => 'Pak Samidi',
            'role' => 'nelayan',
            'status' => 'active',
        ]);

        $species = FishSpecies::create([
            'name' => 'Kakap Merah Segar',
            'description' => 'Daging putih tebal, manis, cocok untuk sup ikan maupun bakar bumbu kuning.',
        ]);

        $catch = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $species->species_id,
            'weight_kg' => 25,
            'capture_date' => now()->toDateString(),
        ]);

        Product::create([
            'catch_id' => $catch->catch_id,
            'price_per_kg' => 95000,
            'stock_kg' => 12,
            'is_published' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('customer.katalog'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Katalog')
                ->has('products', 1)
                ->where('products.0.species_name', 'Kakap Merah Segar')
                ->where('products.0.description', 'Daging putih tebal, manis, cocok untuk sup ikan maupun bakar bumbu kuning.')
                ->where('products.0.freshness_label', 'Sangat Segar (Hari Ini)')
                ->where('products.0.nelayan_name', 'Pak Samidi')
                ->where('products.0.stock_kg', 12)
            );
    }
}
