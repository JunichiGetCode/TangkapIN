<?php

namespace Tests\Feature;

use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\NelayanPayout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\NelayanPayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NelayanPayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $nelayan;
    private User $otherNelayan;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Andi Rahman',
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->nelayan = User::factory()->create([
            'name' => 'Pak Samidi',
            'role' => 'nelayan',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->otherNelayan = User::factory()->create([
            'name' => 'Pak Rudi',
            'role' => 'nelayan',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Dewi Lestari',
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    private function seedPaidEarningsFor(User $nelayan, float $subtotal, string $orderStatus = 'lunas'): void
    {
        $species = FishSpecies::create([
            'name' => 'Tuna Sirip Kuning ' . uniqid(),
            'description' => 'Ikan tuna segar kualitas ekspor',
        ]);

        $catch = CatchRecord::create([
            'user_id' => $nelayan->user_id,
            'species_id' => $species->species_id,
            'weight_kg' => 50,
            'capture_date' => now()->toDateString(),
        ]);

        $product = Product::create([
            'catch_id' => $catch->catch_id,
            'price_per_kg' => 100000,
            'stock_kg' => 40,
            'is_published' => true,
        ]);

        $order = Order::create([
            'customer_id' => $this->customer->user_id,
            'total_amount' => $subtotal,
            'shipping_address' => 'Jl. Pelabuhan No. 12, Semarang',
            'status' => $orderStatus,
        ]);

        OrderItem::create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'quantity_kg' => max(1, $subtotal / 100000),
            'subtotal' => $subtotal,
        ]);
    }

    public function test_nelayan_can_request_payout_and_balance_moves_to_pending(): void
    {
        $this->seedPaidEarningsFor($this->nelayan, 1000000, 'lunas');
        // Pesanan belum dibayar tidak boleh menambah saldo aktif
        $this->seedPaidEarningsFor($this->nelayan, 500000, 'menunggu_pembayaran');

        $response = $this->actingAs($this->nelayan)->post(route('nelayan.penarikan.store'), [
            'amount' => 400000,
            'payout_method' => 'bank_transfer',
            'provider_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Pak Samidi',
            'nelayan_notes' => 'Mohon diproses hari ini',
        ]);

        $response->assertRedirect(route('nelayan.penarikan.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('nelayan_payouts', [
            'nelayan_id' => $this->nelayan->user_id,
            'reference_code' => 'PO-0001',
            'amount' => 400000.00,
            'payout_method' => 'bank_transfer',
            'provider_name' => 'BCA',
            'status' => 'menunggu',
        ]);

        $balance = app(NelayanPayoutService::class)->getBalanceSummary($this->nelayan->user_id);
        $this->assertEquals(1000000.0, $balance['total_earnings']);
        $this->assertEquals(400000.0, $balance['pending_amount']);
        $this->assertEquals(600000.0, $balance['available_balance']);
    }

    public function test_payout_validation_blocks_below_minimum_and_exceeding_available_balance(): void
    {
        $this->seedPaidEarningsFor($this->nelayan, 300000, 'dikirim');

        // 1. Di bawah batas minimal (Rp 50.000)
        $belowMin = $this->actingAs($this->nelayan)->post(route('nelayan.penarikan.store'), [
            'amount' => 25000,
            'payout_method' => 'e_wallet',
            'provider_name' => 'DANA',
            'account_number' => '081234567890',
            'account_holder_name' => 'Pak Samidi',
        ]);
        $belowMin->assertSessionHasErrors('amount');

        // 2. Pengajuan pertama Rp 200.000 berhasil -> sisa saldo aktif Rp 100.000
        $this->actingAs($this->nelayan)->post(route('nelayan.penarikan.store'), [
            'amount' => 200000,
            'payout_method' => 'e_wallet',
            'provider_name' => 'DANA',
            'account_number' => '081234567890',
            'account_holder_name' => 'Pak Samidi',
        ])->assertSessionHasNoErrors();

        // 3. Pengajuan kedua Rp 150.000 melebihi sisa saldo aktif Rp 100.000 -> ditolak
        $exceed = $this->actingAs($this->nelayan)->post(route('nelayan.penarikan.store'), [
            'amount' => 150000,
            'payout_method' => 'e_wallet',
            'provider_name' => 'DANA',
            'account_number' => '081234567890',
            'account_holder_name' => 'Pak Samidi',
        ]);
        $exceed->assertSessionHasErrors('amount');

        $this->assertEquals(1, NelayanPayout::where('nelayan_id', $this->nelayan->user_id)->count());
    }

    public function test_nelayan_only_sees_own_payout_history_and_non_nelayan_is_forbidden(): void
    {
        $this->seedPaidEarningsFor($this->nelayan, 500000, 'lunas');
        $this->seedPaidEarningsFor($this->otherNelayan, 500000, 'lunas');

        $service = app(NelayanPayoutService::class);
        $service->createRequest($this->nelayan, [
            'amount' => 150000,
            'payout_method' => 'bank_transfer',
            'provider_name' => 'BRI',
            'account_number' => '9876543210',
            'account_holder_name' => 'Pak Samidi',
        ]);
        $service->createRequest($this->otherNelayan, [
            'amount' => 200000,
            'payout_method' => 'e_wallet',
            'provider_name' => 'OVO',
            'account_number' => '081299998888',
            'account_holder_name' => 'Pak Rudi',
        ]);

        $this->actingAs($this->nelayan)
            ->get(route('nelayan.penarikan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Nelayan/Penarikan/Index')
                ->where('counts.all', 1)
                ->has('payouts.data', 1)
                ->where('payouts.data.0.provider_name', 'BRI')
                ->where('payouts.data.0.masked_account', 'BRI ••••3210')
            );

        // Customer & Admin tidak boleh mengakses endpoint Nelayan
        $this->actingAs($this->customer)->get(route('nelayan.penarikan.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('nelayan.penarikan.index'))->assertForbidden();
    }

    public function test_admin_can_list_filter_and_search_all_payout_requests(): void
    {
        $this->seedPaidEarningsFor($this->nelayan, 800000, 'lunas');
        $this->seedPaidEarningsFor($this->otherNelayan, 800000, 'lunas');

        $service = app(NelayanPayoutService::class);
        $p1 = $service->createRequest($this->nelayan, [
            'amount' => 300000,
            'payout_method' => 'bank_transfer',
            'provider_name' => 'BCA',
            'account_number' => '111122227890',
            'account_holder_name' => 'Pak Samidi',
        ]);
        $service->createRequest($this->otherNelayan, [
            'amount' => 250000,
            'payout_method' => 'e_wallet',
            'provider_name' => 'GoPay',
            'account_number' => '081355554444',
            'account_holder_name' => 'Pak Rudi',
        ]);

        // List semua pengajuan
        $this->actingAs($this->admin)
            ->get(route('admin.penarikan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Penarikan/Index')
                ->where('summary.pendingCount', 2)
                ->where('summary.pendingAmount', 550000)
                ->has('payouts.data', 2)
            );

        // Pencarian berdasarkan nama nelayan atau kode referensi
        $this->actingAs($this->admin)
            ->get(route('admin.penarikan.index', ['search' => $p1->reference_code]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('payouts.data', 1)
                ->where('payouts.data.0.nelayan.name', 'Pak Samidi')
            );

        // Nelayan dan Customer dilarang mengakses halaman Admin
        $this->actingAs($this->nelayan)->get(route('admin.penarikan.index'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('admin.penarikan.index'))->assertForbidden();
    }

    public function test_admin_can_approve_payout_with_transfer_proof_and_updates_nelayan_dashboard(): void
    {
        Storage::fake('public');

        $this->seedPaidEarningsFor($this->nelayan, 750000, 'lunas');
        $payout = app(NelayanPayoutService::class)->createRequest($this->nelayan, [
            'amount' => 500000,
            'payout_method' => 'bank_transfer',
            'provider_name' => 'BNI',
            'account_number' => '4455667788',
            'account_holder_name' => 'Pak Samidi',
        ]);

        // Wajib unggah bukti transfer
        $this->actingAs($this->admin)
            ->patch(route('admin.penarikan.approve', $payout->payout_id), [])
            ->assertSessionHasErrors('transfer_proof');

        // Approve dengan file bukti transfer
        $proofFile = UploadedFile::fake()->create('bukti-transfer.jpg', 120, 'image/jpeg');

        $this->actingAs($this->admin)
            ->patch(route('admin.penarikan.approve', $payout->payout_id), [
                'transfer_proof' => $proofFile,
                'admin_notes' => 'Transfer berhasil via BNI Mobile',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payout->refresh();
        $this->assertSame('disetujui', $payout->status);
        $this->assertSame($this->admin->user_id, $payout->processed_by);
        $this->assertNotNull($payout->processed_at);
        $this->assertNotNull($payout->transfer_proof_path);
        Storage::disk('public')->assertExists($payout->transfer_proof_path);

        // Saldo pending = 0, approved = 500.000, available = 250.000
        $balance = app(NelayanPayoutService::class)->getBalanceSummary($this->nelayan->user_id);
        $this->assertEquals(0.0, $balance['pending_amount']);
        $this->assertEquals(500000.0, $balance['approved_amount']);
        $this->assertEquals(250000.0, $balance['available_balance']);

        // Tidak dapat diproses ulang (double-approval dicegah)
        $this->actingAs($this->admin)
            ->patch(route('admin.penarikan.reject', $payout->payout_id), [
                'rejection_reason' => 'Percobaan tolak ulang',
            ])
            ->assertSessionHasErrors('status');

        // AC #6: Dasbor Nelayan menerima status terbaru & notifikasi beserta waktu pemrosesan admin
        $this->actingAs($this->nelayan)
            ->get(route('nelayan.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Nelayan/Dashboard')
                ->where('payoutSummary.available_balance', 250000)
                ->where('payoutSummary.latest_update.status', 'disetujui')
                ->where('payoutSummary.latest_update.processor_name', 'Andi Rahman')
                ->where('notifications.items.0.status', 'disetujui')
            );
    }

    public function test_admin_can_reject_payout_with_reason_and_balance_is_automatically_restored(): void
    {
        $this->seedPaidEarningsFor($this->nelayan, 600000, 'lunas');
        $service = app(NelayanPayoutService::class);

        $payout = $service->createRequest($this->nelayan, [
            'amount' => 450000,
            'payout_method' => 'bank_transfer',
            'provider_name' => 'Mandiri',
            'account_number' => '130009998888',
            'account_holder_name' => 'Pak Samidi',
        ]);

        // Sebelum ditolak: saldo aktif 150.000, tertahan 450.000
        $before = $service->getBalanceSummary($this->nelayan->user_id);
        $this->assertEquals(150000.0, $before['available_balance']);
        $this->assertEquals(450000.0, $before['pending_amount']);

        // Menolak tanpa alasan gagal validasi
        $this->actingAs($this->admin)
            ->patch(route('admin.penarikan.reject', $payout->payout_id), [
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors('rejection_reason');

        // Menolak dengan alasan valid
        $this->actingAs($this->admin)
            ->patch(route('admin.penarikan.reject', $payout->payout_id), [
                'rejection_reason' => 'Nomor rekening tujuan tidak ditemukan pada bank terkait.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payout->refresh();
        $this->assertSame('ditolak', $payout->status);
        $this->assertSame('Nomor rekening tujuan tidak ditemukan pada bank terkait.', $payout->rejection_reason);
        $this->assertSame($this->admin->user_id, $payout->processed_by);
        $this->assertNotNull($payout->processed_at);

        // Setelah ditolak: saldo aktif otomatis kembali utuh 600.000, tertahan 0
        $after = $service->getBalanceSummary($this->nelayan->user_id);
        $this->assertEquals(600000.0, $after['available_balance']);
        $this->assertEquals(0.0, $after['pending_amount']);
    }
}
