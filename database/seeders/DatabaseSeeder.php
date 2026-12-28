<?php

namespace Database\Seeders;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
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

        // Akun Nelayan & Customer (sesuai Mockup Manajemen Pengguna & Data Panen)
        $nelayanList = [
            ['name' => 'Abdul Karim',    'email' => 'abdul.karim@tangkapin.id', 'status' => 'active'],
            ['name' => 'Rahmat Hidayat', 'email' => 'rahmat.hidayat@tangkapin.id', 'status' => 'active'],
            ['name' => 'Junaidi',        'email' => 'junaidi@tangkapin.id', 'status' => 'blocked'],
            ['name' => 'Hasan Basri',    'email' => 'hasan.basri@tangkapin.id', 'status' => 'active'],
            ['name' => 'M. Yusuf',       'email' => 'myusuf@tangkapin.id', 'status' => 'active'],
            ['name' => 'Supriadi',       'email' => 'supriadi@tangkapin.id', 'status' => 'active'],
            ['name' => 'Ahmad Fauzi',    'email' => 'ahmadfauzi@tangkapin.id', 'status' => 'active'],
            ['name' => 'Irwan Saputra',  'email' => 'irwan@tangkapin.id', 'status' => 'active'],
        ];

        $nelayanUsers = [];
        foreach ($nelayanList as $n) {
            $nelayanUsers[] = User::firstOrCreate(
                ['email' => $n['email']],
                [
                    'name'     => $n['name'],
                    'password' => Hash::make('password'),
                    'role'     => 'nelayan',
                    'status'   => $n['status'],
                ]
            );
        }

        $customerList = [
            ['name' => 'Rani Prameswari', 'email' => 'rani.prameswari@email.com', 'status' => 'active'],
            ['name' => 'Bima Santoso',    'email' => 'bima.santoso@email.com',    'status' => 'active'],
            ['name' => 'Sari Wulandari',  'email' => 'sari.wulandari@email.com',  'status' => 'blocked'],
            ['name' => 'Dapur Bahari',    'email' => 'admin@dapurbahari.id',      'status' => 'active'],
        ];

        foreach ($customerList as $c) {
            User::firstOrCreate(
                ['email' => $c['email']],
                [
                    'name'     => $c['name'],
                    'password' => Hash::make('password'),
                    'role'     => 'customer',
                    'status'   => $c['status'],
                ]
            );
        }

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
            [
                'description' => 'Ikan pelagis berukuran besar dengan daging berkualitas tinggi, cocok untuk sashimi dan ekspor.',
                'image_path' => '/images/seafood/tuna-sirip-kuning.jpg',
            ]
        );

        $tongkol = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Tongkol'],
            [
                'description' => 'Ikan konsumsi populer dengan tekstur daging padat dan bernutrisi tinggi.',
                'image_path' => '/images/seafood/ikan-tongkol.jpg',
            ]
        );

        $cakalang = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Cakalang'],
            [
                'description' => 'Bahan baku utama ikan asap dan olahan laut khas nusantara.',
                'image_path' => '/images/seafood/ikan-cakalang.jpg',
            ]
        );

        $kakap = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Kakap Merah'],
            [
                'description' => 'Ikan karang dengan rasa gurih lembut, komoditas favorit restoran hidangan laut.',
                'image_path' => '/images/seafood/kakap-merah.jpg',
            ]
        );

        $kembung = FishSpecies::firstOrCreate(
            ['name' => 'Ikan Kembung'],
            [
                'description' => 'Ikan air laut kaya omega-3 yang terjangkau dan digemari masyarakat luas.',
                'image_path' => '/images/seafood/ikan-kembung.jpg',
            ]
        );

        $udang = FishSpecies::firstOrCreate(
            ['name' => 'Udang Windu'],
            [
                'description' => 'Udang laut berukuran besar dengan rasa manis, komoditas ekspor unggulan.',
                'image_path' => '/images/seafood/udang-windu.jpg',
            ]
        );

        $rajungan = FishSpecies::firstOrCreate(
            ['name' => 'Rajungan'],
            [
                'description' => 'Kepiting laut dengan daging lembut dan gurih, banyak diolah menjadi produk kaleng.',
                'image_path' => '/images/seafood/rajungan.jpg',
            ]
        );

        $cumi = FishSpecies::firstOrCreate(
            ['name' => 'Cumi Segar'],
            [
                'description' => 'Cumi laut segar yang kaya protein, bisa diolah menjadi berbagai masakan.',
                'image_path' => '/images/seafood/cumi-segar.jpg',
            ]
        );

        $kerapu = FishSpecies::firstOrCreate(
            ['name' => 'Kerapu Macan'],
            [
                'description' => 'Ikan karang premium dengan nilai ekonomi tinggi dan permintaan ekspor besar.',
                'image_path' => '/images/seafood/kerapu-macan.jpg',
            ]
        );

        $lobster = FishSpecies::firstOrCreate(
            ['name' => 'Lobster Pasir'],
            [
                'description' => 'Lobster laut yang diminati pasar Asia, bernilai jual sangat tinggi.',
                'image_path' => '/images/seafood/lobster-pasir.jpg',
            ]
        );

        // 3. Contoh Data Tangkapan Awal (Catch Records)
        $catch1 = CatchRecord::create([
            'user_id'      => $nelayan->user_id,
            'species_id'   => $tuna->species_id,
            'weight_kg'    => 75.50,
            'capture_date' => now()->subDays(1)->toDateString(),
        ]);

        $catch2 = CatchRecord::create([
            'user_id'      => $nelayan->user_id,
            'species_id'   => $kakap->species_id,
            'weight_kg'    => 40.00,
            'capture_date' => now()->toDateString(),
        ]);

        // Catch records tambahan untuk pengujian halaman Data Panen
        $allNelayan = array_merge([$nelayan], $nelayanUsers);
        $allSpecies = [$tuna, $tongkol, $cakalang, $kakap, $kembung, $udang, $rajungan, $cumi, $kerapu, $lobster];

        $sampleCatches = [
            ['nelayan' => 'Abdul Karim',    'species' => 'Ikan Kakap Merah',       'weight' => 32.50, 'days_ago' => 0],
            ['nelayan' => 'Rahmat Hidayat', 'species' => 'Ikan Tongkol',           'weight' => 55.00, 'days_ago' => 1],
            ['nelayan' => 'Junaidi',        'species' => 'Udang Windu',            'weight' => 18.75, 'days_ago' => 1],
            ['nelayan' => 'Hasan Basri',    'species' => 'Rajungan',               'weight' => 12.00, 'days_ago' => 2],
            ['nelayan' => 'M. Yusuf',       'species' => 'Ikan Tuna Sirip Kuning', 'weight' => 88.00, 'days_ago' => 2],
            ['nelayan' => 'Supriadi',       'species' => 'Cumi Segar',             'weight' => 24.50, 'days_ago' => 3],
            ['nelayan' => 'Ahmad Fauzi',    'species' => 'Kerapu Macan',           'weight' => 15.00, 'days_ago' => 3],
            ['nelayan' => 'Irwan Saputra',  'species' => 'Lobster Pasir',          'weight' => 9.80,  'days_ago' => 4],
            ['nelayan' => 'Pak Joko (Nelayan)', 'species' => 'Ikan Cakalang',      'weight' => 61.25, 'days_ago' => 4],
            ['nelayan' => 'Abdul Karim',    'species' => 'Ikan Kembung',           'weight' => 47.00, 'days_ago' => 5],
        ];

        foreach ($sampleCatches as $sample) {
            $nelayanUser = collect($allNelayan)->first(fn($u) => $u->name === $sample['nelayan']);
            $speciesObj  = collect($allSpecies)->first(fn($s) => $s->name === $sample['species']);

            if ($nelayanUser && $speciesObj) {
                CatchRecord::create([
                    'user_id'      => $nelayanUser->user_id,
                    'species_id'   => $speciesObj->species_id,
                    'weight_kg'    => $sample['weight'],
                    'capture_date' => now()->subDays($sample['days_ago'])->toDateString(),
                ]);
            }
        }

        // 4. Contoh Produk Siap Jual di Etalase (Products)
        $productTuna = Product::create([
            'catch_id' => $catch1->catch_id,
            'price_per_kg' => 65000.00,
            'stock_kg' => 50.00,
            'is_published' => true,
        ]);

        $productKakap = Product::create([
            'catch_id' => $catch2->catch_id,
            'price_per_kg' => 85000.00,
            'stock_kg' => 35.00,
            'is_published' => true,
        ]);

        // 5. Contoh Data Pesanan (Orders, OrderItems, Payments) untuk Pengujian Admin & Customer
        if (Order::count() === 0) {
            $rani = User::where('email', 'rani.prameswari@email.com')->first() ?? $customer;
            $bima = User::where('email', 'bima.santoso@email.com')->first() ?? $customer;

            $seedOrders = [
                [
                    'customer' => $customer,
                    'status' => 'menunggu_pembayaran',
                    'shipping_address' => 'Jl. Pantai Indah No. 18, Kel. Pluit, Kec. Penjaringan, Jakarta Utara 14450',
                    'hours_ago' => 2,
                    'payment' => null,
                    'items' => [
                        ['product' => $productKakap, 'qty' => 2],
                        ['product' => $productTuna, 'qty' => 3],
                    ],
                ],
                [
                    'customer' => $customer,
                    'status' => 'lunas',
                    'shipping_address' => 'Jl. Pantai Indah No. 18, Kel. Pluit, Kec. Penjaringan, Jakarta Utara 14450',
                    'hours_ago' => 6,
                    'payment' => ['type' => 'bank_transfer', 'status' => 'settlement'],
                    'items' => [
                        ['product' => $productTuna, 'qty' => 4],
                    ],
                ],
                [
                    'customer' => $rani,
                    'status' => 'lunas',
                    'shipping_address' => 'Jl. Kemang Raya No. 42, Kec. Mampang Prapatan, Jakarta Selatan 12730',
                    'hours_ago' => 12,
                    'payment' => ['type' => 'qris', 'status' => 'settlement'],
                    'items' => [
                        ['product' => $productKakap, 'qty' => 3],
                    ],
                ],
                [
                    'customer' => $customer,
                    'status' => 'dikirim',
                    'shipping_address' => 'Jl. Pantai Indah No. 18, Kel. Pluit, Kec. Penjaringan, Jakarta Utara 14450',
                    'hours_ago' => 36,
                    'payment' => ['type' => 'gopay', 'status' => 'settlement'],
                    'items' => [
                        ['product' => $productKakap, 'qty' => 2],
                    ],
                ],
                [
                    'customer' => $bima,
                    'status' => 'dikirim',
                    'shipping_address' => 'Jl. Diponegoro No. 105, Kota Semarang, Jawa Tengah 50241',
                    'hours_ago' => 48,
                    'payment' => ['type' => 'bank_transfer', 'status' => 'settlement'],
                    'items' => [
                        ['product' => $productTuna, 'qty' => 5],
                    ],
                ],
            ];

            foreach ($seedOrders as $seed) {
                $totalAmount = collect($seed['items'])->sum(
                    fn ($item) => (float) $item['product']->price_per_kg * (float) $item['qty']
                );

                $order = Order::create([
                    'customer_id' => $seed['customer']->user_id,
                    'total_amount' => $totalAmount,
                    'shipping_address' => $seed['shipping_address'],
                    'status' => $seed['status'],
                ]);
                $order->created_at = now()->subHours($seed['hours_ago']);
                $order->updated_at = now()->subHours($seed['hours_ago']);
                $order->save();

                foreach ($seed['items'] as $item) {
                    OrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $item['product']->product_id,
                        'quantity_kg' => $item['qty'],
                        'subtotal' => (float) $item['product']->price_per_kg * (float) $item['qty'],
                    ]);
                }

                if ($seed['payment']) {
                    Payment::create([
                        'order_id' => $order->order_id,
                        'payment_type' => $seed['payment']['type'],
                        'status' => $seed['payment']['status'],
                        'paid_at' => in_array($seed['payment']['status'], ['settlement', 'capture'], true)
                            ? $order->created_at
                            : null,
                        'payload' => ['source' => 'seeder'],
                    ]);
                }
            }
        }
    }
}
