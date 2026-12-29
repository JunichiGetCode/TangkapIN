<?php

namespace Tests\Feature;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.client_key' => 'SB-Mid-client-TESTKEY',
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.is_production' => false,
        ]);
    }

    private function createPublishedProduct(string $speciesName, float $price, float $stock): Product
    {
        $nelayan = User::create([
            'name' => 'Pak Samidi',
            'email' => uniqid('nelayan_') . '@tangkapin.id',
            'password' => 'password',
            'role' => 'nelayan',
            'status' => 'active',
        ]);

        $species = FishSpecies::create([
            'name' => $speciesName,
            'description' => 'Segar',
        ]);

        $catch = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $species->species_id,
            'weight_kg' => $stock,
            'capture_date' => now()->toDateString(),
        ]);

        return Product::create([
            'catch_id' => $catch->catch_id,
            'price_per_kg' => $price,
            'stock_kg' => $stock,
            'is_published' => true,
        ]);
    }

    public function test_customer_can_open_checkout_page(): void
    {
        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $this->createPublishedProduct('Kakap Merah Segar', 105000, 10);

        $response = $this->actingAs($customer)->get(route('customer.checkout'));

        $response->assertOk();
    }

    public function test_checkout_validates_realtime_stock_and_rejects_when_insufficient(): void
    {
        Http::fake();

        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty2@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $product = $this->createPublishedProduct('Udang Windu Premium', 135000, 3.0);

        // AC #2: Meminta 5 Kg padahal stok hanya 3 Kg -> harus ditolak 422 tanpa memanggil Midtrans
        $response = $this->actingAs($customer)->postJson(route('customer.checkout.process'), [
            'recipient_name' => 'Qwerty',
            'phone' => '081234567890',
            'address' => 'Jl. Pelabuhan Baru No. 18, Semarang',
            'notes' => 'Titip satpam',
            'items' => [
                ['product_id' => $product->product_id, 'quantity_kg' => 5.0],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('code', 'INSUFFICIENT_STOCK');

        $this->assertSame(0, Order::count());
        $this->assertEquals(3.0, (float) $product->fresh()->stock_kg);
        Http::assertNothingSent();
    }

    public function test_checkout_creates_official_midtrans_snap_token_syncs_pending_va_and_settles_payment(): void
    {
        $statusCallCount = 0;

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => '66e4fa55-fdac-4ef9-91b5-733b97d1b862',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/66e4fa55-fdac-4ef9-91b5-733b97d1b862',
            ], 201),
            'https://api.sandbox.midtrans.com/v2/*/status' => function () use (&$statusCallCount) {
                $statusCallCount++;

                // Panggilan 1: Customer baru memilih BCA VA di Midtrans Snap (pending)
                if ($statusCallCount === 1) {
                    return Http::response([
                        'status_code' => '201',
                        'transaction_status' => 'pending',
                        'payment_type' => 'bank_transfer',
                        'va_numbers' => [
                            ['bank' => 'bca', 'va_number' => '8277081234567890'],
                        ],
                    ], 200);
                }

                // Panggilan 2: Customer selesai bayar VA di simulator.sandbox.midtrans.com (settlement)
                return Http::response([
                    'status_code' => '200',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'bank_transfer',
                    'settlement_time' => '2026-12-25 09:50:00',
                    'va_numbers' => [
                        ['bank' => 'bca', 'va_number' => '8277081234567890'],
                    ],
                ], 200);
            },
        ]);

        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty3@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $product = $this->createPublishedProduct('Kakap Merah Segar', 105000, 10.0);

        // AC #1 & #3: Buat pesanan & dapatkan Snap Token resmi Midtrans
        $res = $this->actingAs($customer)
            ->withSession(['cart' => [$product->product_id => ['product_id' => $product->product_id, 'quantity_kg' => 2.0]]])
            ->postJson(route('customer.checkout.process'), [
                'recipient_name' => 'Qwerty',
                'phone' => '081234567890',
                'address' => 'Jl. Pelabuhan Baru No. 18',
                'notes' => 'Pagi hari',
                'items' => [
                    ['product_id' => $product->product_id, 'quantity_kg' => 2.0],
                ],
            ]);

        $res->assertStatus(201)
            ->assertJsonPath('order.status', 'menunggu_pembayaran')
            ->assertJsonPath('order.subtotal_produk', 210000)
            ->assertJsonPath('order.shipping_fee', 10000)
            ->assertJsonPath('order.total_amount', 220000)
            ->assertJsonPath('snap_token', '66e4fa55-fdac-4ef9-91b5-733b97d1b862');

        $orderId = $res->json('order.order_id');
        $this->assertEquals(8.0, (float) $product->fresh()->stock_kg);

        // Tahap Pending: Nomor BCA VA dari Midtrans berhasil terekam untuk diinput ke Simulator Midtrans
        $pendingSync = $this->actingAs($customer)->postJson(route('customer.checkout.sync-status', $orderId), [
            'client_context' => 'on_pending',
        ]);
        $pendingSync->assertOk()
            ->assertJsonPath('order.status', 'menunggu_pembayaran')
            ->assertJsonPath('order.payment_instruction.code', '8277081234567890');

        // AC #4: Setelah bayar di Simulator Web Midtrans, status otomatis menjadi 'lunas' & paid_at terisi
        $settledSync = $this->actingAs($customer)->postJson(route('customer.checkout.sync-status', $orderId), [
            'client_context' => 'auto_poll',
        ]);

        $settledSync->assertOk()
            ->assertJsonPath('order.status', 'lunas');
        $this->assertEquals(8.0, (float) $product->fresh()->stock_kg);
        $this->assertNotNull(Order::find($orderId)->payment?->paid_at);
    }

    public function test_expired_or_closed_midtrans_payment_restores_stock_and_allows_retry(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::sequence()
                ->push([
                    'token' => 'snap-token-initial-001',
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-initial-001',
                ], 201)
                ->push([
                    'token' => 'snap-token-retry-002',
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-retry-002',
                ], 201),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '407',
                'transaction_status' => 'expire',
                'payment_type' => 'qris',
            ], 200),
            'https://api.sandbox.midtrans.com/v2/*/cancel' => Http::response([
                'status_code' => '200',
            ], 200),
        ]);

        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty4@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $product = $this->createPublishedProduct('Cumi Segar', 85000, 6.0);

        $res = $this->actingAs($customer)->postJson(route('customer.checkout.process'), [
            'recipient_name' => 'Qwerty',
            'phone' => '081234567890',
            'address' => 'Jl. Tanjung Mas No. 5',
            'items' => [
                ['product_id' => $product->product_id, 'quantity_kg' => 3.0],
            ],
        ]);

        $orderId = $res->json('order.order_id');
        $this->assertEquals(3.0, (float) $product->fresh()->stock_kg);

        // AC #5: Transaksi kedaluwarsa di Midtrans -> stok dikembalikan ke 6.0 Kg & status 'batal'
        $fail = $this->actingAs($customer)->postJson(route('customer.checkout.sync-status', $orderId), [
            'client_context' => 'on_error',
        ]);

        $fail->assertOk()
            ->assertJsonPath('order.status', 'batal');
        $this->assertEquals(6.0, (float) $product->fresh()->stock_kg);

        // AC #5: Customer menekan Coba Bayar Ulang -> Snap token baru diterbitkan & stok kembali dialokasikan
        $retry = $this->actingAs($customer)->postJson(route('customer.checkout.retry', $orderId));
        $retry->assertOk()
            ->assertJsonPath('order.status', 'menunggu_pembayaran')
            ->assertJsonPath('snap_token', 'snap-token-retry-002');
        $this->assertEquals(3.0, (float) $product->fresh()->stock_kg);
    }

    public function test_invalid_midtrans_key_rolls_back_order_and_preserves_stock(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'error' => 'Unauthorized',
            ], 401),
        ]);

        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty_unauth@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $product = $this->createPublishedProduct('Tuna Sirip Kuning', 65000, 5.0);

        $res = $this->actingAs($customer)->postJson(route('customer.checkout.process'), [
            'recipient_name' => 'Qwerty',
            'phone' => '081234567890',
            'address' => 'Jl. Pelabuhan No. 1',
            'items' => [
                ['product_id' => $product->product_id, 'quantity_kg' => 1.0],
            ],
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('code', 'MIDTRANS_UNAUTHORIZED');

        $this->assertSame(0, Order::count());
        $this->assertEquals(5.0, (float) $product->fresh()->stock_kg);
    }

    public function test_shipping_fee_is_calculated_at_5000_per_kg_across_multiple_items(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-ongkir-per-kg',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-ongkir-per-kg',
            ], 201),
        ]);

        $customer = User::create([
            'name' => 'Pembeli Ongkir',
            'email' => 'ongkir@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $tuna = $this->createPublishedProduct('Tuna Segar', 60000, 10.0);
        $cumi = $this->createPublishedProduct('Cumi Segar', 80000, 10.0);

        // 2.5 Kg Tuna (150.000) + 1.5 Kg Cumi (120.000) = 4 Kg -> ongkir 4 x 5.000 = 20.000, total = 290.000
        $res = $this->actingAs($customer)->postJson(route('customer.checkout.process'), [
            'recipient_name' => 'Pembeli Ongkir',
            'phone' => '081234567890',
            'address' => 'Jl. Pelabuhan Baru No. 9, Semarang',
            'items' => [
                ['product_id' => $tuna->product_id, 'quantity_kg' => 2.5],
                ['product_id' => $cumi->product_id, 'quantity_kg' => 1.5],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('order.subtotal_produk', 270000)
            ->assertJsonPath('order.shipping_fee', 20000)
            ->assertJsonPath('order.total_weight_kg', 4)
            ->assertJsonPath('order.total_amount', 290000);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && (int) $request['transaction_details']['gross_amount'] === 290000;
        });
    }

    public function test_midtrans_webhook_verifies_signature_key(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-secret-test']);

        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty5@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $order = Order::create([
            'customer_id' => $customer->user_id,
            'total_amount' => 150000.00,
            'shipping_address' => 'Jl. Laut No. 1',
            'status' => 'menunggu_pembayaran',
        ]);

        // Signature salah -> harus ditolak 403
        $bad = $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->order_id,
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ]);
        $bad->assertStatus(403);
        $this->assertSame('menunggu_pembayaran', $order->fresh()->status);

        // Signature valid -> otomatis lunas
        $validSig = hash('sha512', $order->order_id . '200' . '150000.00' . 'SB-Mid-server-secret-test');
        $good = $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->order_id,
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $validSig,
        ]);
        $good->assertOk()
            ->assertJsonPath('status', 'lunas');
        $this->assertSame('lunas', $order->fresh()->status);
    }
}
