<?php

namespace Tests\Feature;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCheckoutTest extends TestCase
{
    use RefreshDatabase;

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
        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty2@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $product = $this->createPublishedProduct('Udang Windu Premium', 135000, 3.0);

        // AC #2: Meminta 5 Kg padahal stok hanya 3 Kg -> harus ditolak 422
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
    }

    public function test_checkout_creates_pending_order_deducts_stock_and_completes_on_settlement(): void
    {
        $customer = User::create([
            'name' => 'Qwerty Customer',
            'email' => 'qwerty3@tangkapin.id',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $product = $this->createPublishedProduct('Kakap Merah Segar', 105000, 10.0);

        // AC #1 & #3: Buat pesanan (2 Kg * 105.000 + 45.000 ongkir = 255.000)
        $res = $this->actingAs($customer)->postJson(route('customer.checkout.process'), [
            'recipient_name' => 'Qwerty',
            'phone' => '081234567890',
            'address' => 'Jl. Pelabuhan Baru No. 18',
            'notes' => 'Pagi hari',
            'items' => [
                ['product_id' => $product->product_id, 'quantity_kg' => 2.0],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('order.status', 'menunggu_pembayaran');

        $orderId = $res->json('order.order_id');
        $this->assertNotEmpty($res->json('snap_token'));
        $this->assertEquals(8.0, (float) $product->fresh()->stock_kg);

        // AC #4: Simulasi callback sukses -> status menjadi 'lunas' & stok tetap terpotong
        $cb = $this->actingAs($customer)->postJson(route('customer.checkout.snap-result', $orderId), [
            'result_status' => 'settlement',
            'payment_type' => 'bca_va',
        ]);

        $cb->assertOk()
            ->assertJsonPath('order.status', 'lunas');
        $this->assertEquals(8.0, (float) $product->fresh()->stock_kg);
    }

    public function test_failed_or_expired_payment_restores_stock_and_allows_retry(): void
    {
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

        // AC #5: Pembayaran kedaluwarsa/batal -> stok wajib dikembalikan ke 6.0 Kg!
        $fail = $this->actingAs($customer)->postJson(route('customer.checkout.snap-result', $orderId), [
            'result_status' => 'expire',
            'payment_type' => 'qris',
        ]);

        $fail->assertOk()
            ->assertJsonPath('order.status', 'batal');
        $this->assertEquals(6.0, (float) $product->fresh()->stock_kg);

        // AC #5: Customer menekan tombol Coba Bayar Ulang -> stok dialokasikan kembali & status 'menunggu_pembayaran'
        $retry = $this->actingAs($customer)->postJson(route('customer.checkout.retry', $orderId));
        $retry->assertOk()
            ->assertJsonPath('order.status', 'menunggu_pembayaran');
        $this->assertEquals(3.0, (float) $product->fresh()->stock_kg);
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
