<?php

namespace Tests\Feature;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderLogisticsAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private User $otherCustomer;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY123');

        $this->admin = User::factory()->create([
            'name' => 'Admin TangkapIN',
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $nelayan = User::factory()->create([
            'name' => 'Pak Joko',
            'role' => 'nelayan',
            'status' => 'active',
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Rani Prameswari',
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->otherCustomer = User::factory()->create([
            'name' => 'Bima Santoso',
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $species = FishSpecies::create([
            'name' => 'Kakap Merah Segar',
            'description' => 'Ikan kakap segar hasil laut',
        ]);

        $catch = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $species->species_id,
            'weight_kg' => 50,
            'capture_date' => now()->toDateString(),
        ]);

        $this->product = Product::create([
            'catch_id' => $catch->catch_id,
            'price_per_kg' => 85000,
            'stock_kg' => 30,
            'is_published' => true,
        ]);
    }

    private function createOrderFor(User $customer, string $status = 'menunggu_pembayaran', int $secondsAgo = 0): Order
    {
        $qty = 2;
        $subtotal = 170000;

        $order = Order::create([
            'customer_id' => $customer->user_id,
            'total_amount' => $subtotal,
            'shipping_address' => 'Jl. Pantai Indah No. 18, Jakarta Utara',
            'status' => $status,
        ]);

        if ($secondsAgo > 0) {
            $order->created_at = now()->subSeconds($secondsAgo);
            $order->updated_at = now()->subSeconds($secondsAgo);
            $order->save();
        }

        OrderItem::create([
            'order_id' => $order->order_id,
            'product_id' => $this->product->product_id,
            'quantity_kg' => $qty,
            'subtotal' => $subtotal,
        ]);

        return $order;
    }

    public function test_ac1_admin_sees_orders_list_ordered_newest_first(): void
    {
        $older = $this->createOrderFor($this->otherCustomer, 'lunas', 120);
        $newer = $this->createOrderFor($this->customer, 'menunggu_pembayaran', 10);

        $response = $this->actingAs($this->admin)->get('/admin/pesanan');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Pesanan/Index')
            ->has('orders', 2)
            ->where('orders.0.order_id', $newer->order_id)
            ->where('orders.0.customer_name', 'Rani Prameswari')
            ->where('orders.0.status', 'menunggu_pembayaran')
            ->where('orders.1.order_id', $older->order_id)
            ->where('orders.1.status', 'lunas')
        );
    }

    public function test_ac2_admin_can_filter_by_status_and_search_customer_name(): void
    {
        $this->createOrderFor($this->customer, 'menunggu_pembayaran');
        $lunasOrder = $this->createOrderFor($this->otherCustomer, 'lunas');
        $this->createOrderFor($this->customer, 'dikirim');

        $this->actingAs($this->admin)
            ->get('/admin/pesanan?status=lunas&search=Bima')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders', 1)
                ->where('orders.0.order_id', $lunasOrder->order_id)
                ->where('orders.0.customer_name', 'Bima Santoso')
            );
    }

    public function test_ac3_midtrans_webhook_rejects_invalid_signature_key(): void
    {
        $order = $this->createOrderFor($this->customer, 'menunggu_pembayaran');

        $response = $this->postJson('/api/midtrans/webhook', [
            'order_id' => $order->order_id,
            'status_code' => '200',
            'gross_amount' => '170000.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'signature_key' => 'invalid-signature-key',
        ]);

        $response->assertStatus(403);
        $this->assertEquals('menunggu_pembayaran', $order->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_ac3_midtrans_webhook_accepts_valid_signature_and_marks_order_lunas(): void
    {
        $order = $this->createOrderFor($this->customer, 'menunggu_pembayaran');
        $statusCode = '200';
        $grossAmount = '170000.00';
        $serverKey = 'SB-Mid-server-TESTKEY123';
        $validSignature = hash('sha512', $order->order_id . $statusCode . $grossAmount . $serverKey);

        $response = $this->postJson('/api/midtrans/webhook', [
            'order_id' => $order->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'signature_key' => $validSignature,
        ]);

        $response->assertStatus(200);
        $this->assertEquals('lunas', $order->fresh()->status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->order_id,
            'payment_type' => 'bank_transfer',
            'status' => 'settlement',
        ]);
    }

    public function test_ac4_order_payload_contains_item_details_and_shipping_address(): void
    {
        $order = $this->createOrderFor($this->customer, 'lunas');

        $this->actingAs($this->admin)
            ->get('/admin/pesanan?status=lunas')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.0.order_id', $order->order_id)
                ->where('orders.0.shipping_address', 'Jl. Pantai Indah No. 18, Jakarta Utara')
                ->where('orders.0.items.0.species_name', 'Kakap Merah Segar')
                ->where('orders.0.items.0.quantity_kg', 2)
                ->where('orders.0.items.0.price_per_kg', 85000)
                ->where('orders.0.items.0.subtotal', 170000)
            );
    }

    public function test_ac5_admin_can_mark_lunas_order_as_dikirim_and_customer_sees_update(): void
    {
        $lunasOrder = $this->createOrderFor($this->customer, 'lunas');
        $unpaidOrder = $this->createOrderFor($this->customer, 'menunggu_pembayaran');

        // Unpaid order cannot be marked shipped
        $this->actingAs($this->admin)
            ->patch("/admin/pesanan/{$unpaidOrder->order_id}/tandai-dikirim")
            ->assertSessionHas('error');
        $this->assertEquals('menunggu_pembayaran', $unpaidOrder->fresh()->status);

        // Lunas order can be marked shipped
        $this->actingAs($this->admin)
            ->patch("/admin/pesanan/{$lunasOrder->order_id}/tandai-dikirim")
            ->assertSessionHas('success');
        $this->assertEquals('dikirim', $lunasOrder->fresh()->status);

        // Customer sees 'dikirim' status on /pesanan (and does not see other customer's orders)
        $this->createOrderFor($this->otherCustomer, 'lunas');
        $this->actingAs($this->customer)
            ->get('/pesanan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Pesanan/Index')
                ->has('orders', 2)
                ->where('counts.dikirim', 1)
            );
    }

    public function test_ac6_empty_state_returned_when_no_orders_match_filter(): void
    {
        $this->createOrderFor($this->customer, 'menunggu_pembayaran');

        $this->actingAs($this->admin)
            ->get('/admin/pesanan?status=dikirim')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders', 0)
            );
    }

    public function test_latest_lunas_order_banner_prop_persists_across_status_tabs(): void
    {
        $lunasOrder = $this->createOrderFor($this->customer, 'lunas', 60);
        $this->createOrderFor($this->otherCustomer, 'dikirim', 10);

        $this->actingAs($this->admin)
            ->get('/admin/pesanan?status=dikirim')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders', 1)
                ->where('counts.lunas', 1)
                ->where('latestLunasOrder.order_id', $lunasOrder->order_id)
                ->where('latestLunasOrder.customer_name', 'Rani Prameswari')
            );
    }

    public function test_midtrans_webhook_handles_null_fraud_status_capture_and_is_idempotent(): void
    {
        $order = $this->createOrderFor($this->customer, 'menunggu_pembayaran');
        $statusCode = '200';
        $grossAmount = '170000.00';
        $serverKey = 'SB-Mid-server-TESTKEY123';
        $validSignature = hash('sha512', $order->order_id . $statusCode . $grossAmount . $serverKey);

        $this->postJson('/api/midtrans/webhook', [
            'order_id' => $order->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'capture',
            'payment_type' => 'credit_card',
            'fraud_status' => null,
            'signature_key' => $validSignature,
        ])->assertStatus(200);

        $this->assertEquals('lunas', $order->fresh()->status);

        // Tandai dikirim lalu kirim ulang webhook settlement -> status harus tetap dikirim
        $order->update(['status' => 'dikirim']);

        $this->postJson('/api/midtrans/webhook', [
            'order_id' => $order->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'payment_type' => 'credit_card',
            'signature_key' => $validSignature,
        ])->assertStatus(200);

        $this->assertEquals('dikirim', $order->fresh()->status);
    }
}
