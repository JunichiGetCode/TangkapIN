<?php

namespace Tests\Feature;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private User $otherCustomer;
    private Product $productKakap;
    private Product $productCumi;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.midtrans.server_key', 'SB-Mid-server-US32TESTKEY');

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
            'name' => 'Qwerty',
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->otherCustomer = User::factory()->create([
            'name' => 'Customer Lain',
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $kakap = FishSpecies::create([
            'name' => 'Kakap Merah Segar',
            'description' => 'Ikan kakap segar hasil laut',
        ]);

        $cumi = FishSpecies::create([
            'name' => 'Cumi Segar',
            'description' => 'Cumi segar tangkapan harian',
        ]);

        $catchKakap = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $kakap->species_id,
            'weight_kg' => 50,
            'capture_date' => now()->toDateString(),
        ]);

        $catchCumi = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $cumi->species_id,
            'weight_kg' => 40,
            'capture_date' => now()->toDateString(),
        ]);

        $this->productKakap = Product::create([
            'catch_id' => $catchKakap->catch_id,
            'price_per_kg' => 105000,
            'stock_kg' => 30,
            'is_published' => true,
        ]);

        $this->productCumi = Product::create([
            'catch_id' => $catchCumi->catch_id,
            'price_per_kg' => 85000,
            'stock_kg' => 25,
            'is_published' => true,
        ]);
    }

    private function createOrderFor(
        User $customer,
        string $status = 'menunggu_pembayaran',
        int $secondsAgo = 0,
        float $shippingFee = 45000,
        ?string $shippingAddress = null
    ): Order {
        $subtotalKakap = 210000; // 2 Kg * 105.000
        $subtotalCumi = 255000;  // 3 Kg * 85.000
        $totalAmount = $subtotalKakap + $subtotalCumi + $shippingFee;

        $order = Order::create([
            'customer_id' => $customer->user_id,
            'total_amount' => $totalAmount,
            'shipping_address' => $shippingAddress
                ?? 'Qwerty (0812 3456 7890) — Jl. Pelabuhan Baru No. 18, Kel. Tanjung Mas, Semarang Utara, Kota Semarang 50174 | Catatan: Kemas es kering',
            'status' => $status,
        ]);

        if ($secondsAgo > 0) {
            $order->created_at = now()->subSeconds($secondsAgo);
            $order->updated_at = now()->subSeconds($secondsAgo);
            $order->save();
        }

        OrderItem::create([
            'order_id' => $order->order_id,
            'product_id' => $this->productKakap->product_id,
            'quantity_kg' => 2,
            'subtotal' => $subtotalKakap,
        ]);

        OrderItem::create([
            'order_id' => $order->order_id,
            'product_id' => $this->productCumi->product_id,
            'quantity_kg' => 3,
            'subtotal' => $subtotalCumi,
        ]);

        return $order;
    }

    public function test_ac1_customer_sees_own_orders_newest_first_with_status_counts_and_filters(): void
    {
        $olderShipped = $this->createOrderFor($this->customer, 'dikirim', 300);
        $midPaid = $this->createOrderFor($this->customer, 'lunas', 120);
        $newestPending = $this->createOrderFor($this->customer, 'menunggu_pembayaran', 10);

        // Pesanan customer lain tidak boleh tampil
        $this->createOrderFor($this->otherCustomer, 'lunas', 5);

        $this->actingAs($this->customer)
            ->get('/pesanan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Pesanan/Index')
                ->has('orders', 3)
                ->where('orders.0.order_id', $newestPending->order_id)
                ->where('orders.0.status', 'menunggu_pembayaran')
                ->where('orders.0.status_label', 'Menunggu Pembayaran')
                ->where('orders.0.total_formatted', 'Rp510.000')
                ->where('orders.1.order_id', $midPaid->order_id)
                ->where('orders.1.status', 'lunas')
                ->where('orders.2.order_id', $olderShipped->order_id)
                ->where('orders.2.status', 'dikirim')
                ->where('counts.all', 3)
                ->where('counts.menunggu_pembayaran', 1)
                ->where('counts.lunas', 1)
                ->where('counts.dikirim', 1)
            );

        // Filter berdasarkan status Lunas
        $this->actingAs($this->customer)
            ->get('/pesanan?status=lunas')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders', 1)
                ->where('orders.0.order_id', $midPaid->order_id)
            );
    }

    public function test_ac2_customer_can_open_order_detail_page_with_complete_breakdown_and_shipping_info(): void
    {
        $order = $this->createOrderFor($this->customer, 'lunas');
        Payment::create([
            'order_id' => $order->order_id,
            'payment_type' => 'bank_transfer',
            'status' => 'settlement',
            'payload' => ['source' => 'test'],
        ]);

        $this->actingAs($this->customer)
            ->get("/pesanan/{$order->order_id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Pesanan/Show')
                ->where('order.order_id', $order->order_id)
                ->where('order.order_code', $order->order_code)
                ->where('order.invoice_number', $order->invoice_number)
                ->where('order.status', 'lunas')
                ->where('order.status_label', 'Lunas')
                ->where('order.payment_method_label', 'Midtrans (Bank Transfer)')
                ->where('order.subtotal_produk', 465000)
                ->where('order.shipping_fee', 45000)
                ->where('order.total_amount', 510000)
                ->where('order.shipping_details.recipient_name', 'Qwerty')
                ->where('order.shipping_details.recipient_phone', '0812 3456 7890')
                ->where('order.shipping_details.address', 'Jl. Pelabuhan Baru No. 18, Kel. Tanjung Mas, Semarang Utara, Kota Semarang 50174')
                ->where('order.shipping_details.notes', 'Kemas es kering')
                ->has('order.items', 2)
                ->where('order.items.0.species_name', 'Kakap Merah Segar')
                ->where('order.items.0.quantity_kg', 2)
                ->where('order.items.0.price_per_kg', 105000)
                ->where('order.items.0.subtotal', 210000)
            );
    }

    public function test_ac2_customer_cannot_view_other_customers_order_detail(): void
    {
        $otherOrder = $this->createOrderFor($this->otherCustomer, 'lunas');

        $this->actingAs($this->customer)
            ->get("/pesanan/{$otherOrder->order_id}")
            ->assertStatus(404);

        // Non-customer (Admin) ditolak di endpoint Customer
        $this->actingAs($this->admin)
            ->get("/pesanan/{$otherOrder->order_id}")
            ->assertStatus(403);
    }

    public function test_ac3_order_status_updates_automatically_from_midtrans_webhook_and_admin_shipment(): void
    {
        $order = $this->createOrderFor($this->customer, 'menunggu_pembayaran');

        // 1. Awal: Menunggu Pembayaran
        $this->actingAs($this->customer)
            ->get("/pesanan/{$order->order_id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.status', 'menunggu_pembayaran')
            );

        // 2. Webhook Midtrans resmi terverifikasi -> otomatis berubah menjadi Lunas
        $statusCode = '200';
        $grossAmount = '510000.00';
        $serverKey = 'SB-Mid-server-US32TESTKEY';
        $signature = hash('sha512', $order->order_id . $statusCode . $grossAmount . $serverKey);

        $this->postJson('/api/midtrans/webhook', [
            'order_id' => $order->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
            'signature_key' => $signature,
        ])->assertStatus(200);

        $this->actingAs($this->customer)
            ->get("/pesanan/{$order->order_id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.status', 'lunas')
                ->where('order.payment_method_label', 'Midtrans (QRIS)')
            );

        // 3. Admin menandai pesanan sebagai Dikirim -> otomatis berubah menjadi Dikirim di sisi Customer
        $this->actingAs($this->admin)
            ->patch("/admin/pesanan/{$order->order_id}/tandai-dikirim")
            ->assertSessionHas('success');

        $this->actingAs($this->customer)
            ->get("/pesanan/{$order->order_id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.status', 'dikirim')
                ->where('order.status_label', 'Dikirim')
            );
    }

    public function test_ac4_empty_state_returned_when_customer_has_no_orders(): void
    {
        $this->actingAs($this->customer)
            ->get('/pesanan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Pesanan/Index')
                ->has('orders', 0)
                ->where('counts.all', 0)
            );
    }
}
