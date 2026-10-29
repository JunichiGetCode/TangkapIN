<?php

namespace Database\Seeders;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Pengguna (Admin, Nelayan, Customer)
        $admin = User::firstOrCreate(
            ['email' => 'admin@tangkapin.id'],
            [
                'name' => 'Admin TangkapIN',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $nelayan = User::firstOrCreate(
            ['email' => 'nelayan@tangkapin.id'],
            [
                'name' => 'Pak Joko (Nelayan)',
                'password' => Hash::make('password'),
                'role' => 'nelayan',
                'status' => 'active',
            ]
        );

        $customer = User::firstOrCreate(
            ['email' => 'customer@tangkapin.id'],
            [
                'name' => 'Budi Santoso (Customer)',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'status' => 'active',
            ]
        );

        // 2. Master Data Spesies Ikan
        $tuna = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Tuna Sirip Kuning'],
            ['description' => 'Ikan pelagis berukuran besar dengan daging berkualitas tinggi, cocok untuk sashimi dan ekspor.']
        );

        $tongkol = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Tongkol'],
            ['description' => 'Ikan konsumsi populer dengan tekstur daging padat dan bernutrisi tinggi.']
        );

        $cakalang = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Cakalang'],
            ['description' => 'Bahan baku utama ikan asap dan olahan laut khas nusantara.']
        );

        $kakap = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Kakap Merah'],
            ['description' => 'Ikan karang dengan rasa gurih lembut, komoditas favorit restoran hidangan laut.']
        );

        $kembung = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Kembung'],
            ['description' => 'Ikan air laut kaya omega-3 yang terjangkau dan digemari masyarakat luas.']
        );

        // 3. Contoh Data Tangkapan Awal (Catch Records)
        $catch1 = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $tuna->species_id,
            'weight_kg' => 75.50,
            'capture_date' => now()->subDays(1)->toDateString(),
        ]);

        $catch2 = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $kakap->species_id,
            'weight_kg' => 40.00,
            'capture_date' => now()->toDateString(),
        ]);

        // 4. Contoh Produk Siap Jual di Etalase (Products)
        Product::create([
            'catch_id' => $catch1->catch_id,
            'price_per_kg' => 65000.00,
            'stock_kg' => 50.00,
            'is_published' => true,
        ]);

        Product::create([
            'catch_id' => $catch2->catch_id,
            'price_per_kg' => 85000.00,
            'stock_kg' => 35.00,
            'is_published' => true,
        ]);
    }
}
