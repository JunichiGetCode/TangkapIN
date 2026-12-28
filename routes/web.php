<?php

use App\Http\Controllers\Admin\AdminCatchRecordController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEconomicReportPresetController;
use App\Http\Controllers\Admin\AdminMasterDataController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPayoutController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CustomerCheckoutController;
use App\Http\Controllers\Customer\CustomerDashboardController;
use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\Customer\KatalogController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\Nelayan\NelayanDashboardController;
use App\Http\Controllers\Nelayan\FishingAdvisoryController;
use App\Http\Controllers\Nelayan\NelayanPayoutController;
use App\Http\Controllers\Nelayan\NelayanPendapatanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes - TangkapIN Marketplace
|--------------------------------------------------------------------------
|
| Terstruktur berdasarkan 3 peran pengguna:
| 1. Admin   -> Prefix /admin
| 2. Nelayan -> Prefix /nelayan
| 3. Customer / Publik -> Root /
|
*/

// Halaman Utama
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// Central Dashboard Dispatcher
Route::get('/dashboard', function () {
    $user = auth()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return match ($user->role) {
        'admin'    => redirect()->route('admin.dashboard'),
        'nelayan'  => redirect()->route('nelayan.dashboard'),
        'customer' => redirect()->route('customer.beranda'),
        default    => redirect()->route('login'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

// Profil Pengguna
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// =========================================================================
// 1. PORTAL NELAYAN (Role: nelayan)
// =========================================================================
Route::middleware(['auth'])->prefix('nelayan')->name('nelayan.')->group(function () {

    // US-23: Dashboard Nelayan & Grafik Tren Kelimpahan
    Route::get('/dashboard', [NelayanDashboardController::class, 'index'])->name('dashboard');

    // Riwayat Tangkapan Nelayan
    Route::get('/riwayat-tangkapan', [NelayanDashboardController::class, 'riwayatTangkapan'])->name('riwayat-tangkapan');

    // US-25 (TAN-61): Melihat rincian pendapatan nelayan
    Route::get('/pendapatan', [NelayanPendapatanController::class, 'index'])->name('pendapatan.index');

    // US-35 (TAN-75): Pengajuan dan Riwayat Penarikan Saldo Nelayan
    Route::get('/penarikan', [NelayanPayoutController::class, 'index'])->name('penarikan.index');
    Route::post('/penarikan', [NelayanPayoutController::class, 'store'])->name('penarikan.store');

    // US-34 (TAN-74): Rekomendasi Spesies dan Panduan Melaut
    Route::get('/rekomendasi', [FishingAdvisoryController::class, 'index'])->name('rekomendasi.index');
});

// =========================================================================
// 1B. PORTAL CUSTOMER (Role: customer)
// =========================================================================
Route::middleware(['auth'])->group(function () {

    Route::get('/beranda', [CustomerDashboardController::class, 'index'])->name('customer.beranda');

    Route::get('/katalog', [KatalogController::class, 'index'])->name('customer.katalog');

    Route::get('/checkout', [CustomerCheckoutController::class, 'index'])->name('customer.checkout');

    Route::get('/customer/checkout', [CustomerCheckoutController::class, 'index'])->name('checkout.index');

    Route::post('/checkout/process', [CustomerCheckoutController::class, 'process'])->name('customer.checkout.process');

    Route::post('/checkout/{orderId}/snap-result', [CustomerCheckoutController::class, 'handleSnapResult'])->name('customer.checkout.snap-result');

    Route::post('/checkout/{orderId}/sync-status', [CustomerCheckoutController::class, 'syncStatus'])->name('customer.checkout.sync-status');

    Route::post('/checkout/{orderId}/cancel', [CustomerCheckoutController::class, 'cancelOrder'])->name('customer.checkout.cancel');

    Route::post('/checkout/{orderId}/retry', [CustomerCheckoutController::class, 'retryPayment'])->name('customer.checkout.retry');

    // Riwayat & Detail Status Pesanan Customer (US-32)
    Route::get('/pesanan', [CustomerOrderController::class, 'index'])->name('customer.pesanan');

    Route::get('/pesanan/{id}', [CustomerOrderController::class, 'show'])->name('customer.pesanan.show');

    Route::get('/customer/pesanan', [CustomerOrderController::class, 'index'])->name('customer.pesanan.index');

    Route::get('/customer/pesanan/{id}', [CustomerOrderController::class, 'show'])->name('customer.pesanan.detail');
});

// Endpoint Webhook Resmi Midtrans Sandbox
Route::post('/api/midtrans/webhook', [MidtransWebhookController::class, 'handle'])->name('midtrans.webhook');

// =========================================================================
// 2. PORTAL ADMIN (Role: admin)
// =========================================================================
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {

    // Admin Dashboard Utama
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // ---------------------------------------------------------------------
    // TAN-47 / US-15: CRUD Preset Laporan Evaluasi Ekonomi
    // ---------------------------------------------------------------------

    // Create: Membuat preset laporan
    Route::post(
        '/economic-reports/presets',
        [AdminEconomicReportPresetController::class, 'store']
    )->name('admin.economic-reports.presets.store');

    // Update: Memperbarui preset laporan
    Route::put(
        '/economic-reports/presets/{presetId}',
        [AdminEconomicReportPresetController::class, 'update']
    )->name('admin.economic-reports.presets.update');

    // Delete: Menghapus preset laporan
    Route::delete(
        '/economic-reports/presets/{presetId}',
        [AdminEconomicReportPresetController::class, 'destroy']
    )->name('admin.economic-reports.presets.destroy');

    // US-07, US-08, US-09: Manajemen Data Panen & Produk Etalase
    Route::get('/data-panen', [AdminCatchRecordController::class, 'index'])->name('admin.panen.index');
    Route::post('/data-panen', [AdminCatchRecordController::class, 'store'])->name('admin.panen.store');
    Route::put('/data-panen/{id}', [AdminCatchRecordController::class, 'update'])->name('admin.panen.update');
    Route::delete('/data-panen/{id}', [AdminCatchRecordController::class, 'destroy'])->name('admin.panen.destroy');
    Route::post('/data-panen/{id}/jadikan-produk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('admin.panen.jadikan-produk');
    Route::post('/data-panen/{id}/jadikanProduk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('admin.panen.jadikanProduk');
    Route::patch('/data-panen/{id}/publikasikan', [AdminCatchRecordController::class, 'publikasikan'])->name('admin.panen.publikasikan');
    Route::patch('/data-panen/{id}/batalkan-publikasi', [AdminCatchRecordController::class, 'batalkanPublikasi'])->name('admin.panen.batalkan-publikasi');

    // US-10 & TAN-32: Etalase Produk
    Route::get('/etalase', [ProductController::class, 'index'])->name('admin.products.index');
    Route::put('/etalase/{productId}', [ProductController::class, 'update'])->name('admin.products.update');

    // US-11: Manajemen dan Pemrosesan Pesanan Customer
    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('admin.pesanan.index');
    Route::patch('/pesanan/{id}/tandai-dikirim', [AdminOrderController::class, 'markAsShipped'])->name('admin.pesanan.mark-shipped');

    // US-35 (TAN-75): Pencairan Saldo Nelayan (Payout Management)
    Route::get('/penarikan', [AdminPayoutController::class, 'index'])->name('admin.penarikan.index');
    Route::patch('/penarikan/{id}/approve', [AdminPayoutController::class, 'approve'])->name('admin.penarikan.approve');
    Route::patch('/penarikan/{id}/reject', [AdminPayoutController::class, 'reject'])->name('admin.penarikan.reject');

    // Master Data - Spesies Ikan (TAN-27, US-17, US-19)
    Route::get('/master-data/spesies', [AdminMasterDataController::class, 'spesiesIndex'])->name('admin.master-data.spesies');
    Route::post('/master-data/spesies', [AdminMasterDataController::class, 'spesiesStore'])->name('admin.master-data.spesies.store');
    Route::put('/master-data/spesies/{id}', [AdminMasterDataController::class, 'spesiesUpdate'])->name('admin.master-data.spesies.update');
    Route::delete('/master-data/spesies/{id}', [AdminMasterDataController::class, 'spesiesDestroy'])->name('admin.master-data.spesies.destroy');

    // US-20: Manajemen Pengguna
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('admin.pengguna.index');
    Route::post('/pengguna', [AdminUserController::class, 'store'])->name('admin.pengguna.store');
    Route::patch('/pengguna/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('admin.pengguna.toggle-status');

    // TAN-55 & TAN-56: Blokir dan buka blokir akun
    Route::patch('/pengguna/{id}/block', [AdminUserController::class, 'block'])->name('admin.pengguna.block');
    Route::patch('/pengguna/{id}/unblock', [AdminUserController::class, 'unblock'])->name('admin.pengguna.unblock');

    // ---------------------------------------------------------------------
    // Route Aliases untuk kompatibilitas kode & tampilan rekan tim
    // ---------------------------------------------------------------------

    Route::get('/data-panen-alt', [AdminCatchRecordController::class, 'index'])->name('data-panen.index');
    Route::post('/data-panen-alt', [AdminCatchRecordController::class, 'store'])->name('data-panen.store');
    Route::put('/data-panen-alt/{id}', [AdminCatchRecordController::class, 'update'])->name('data-panen.update');
    Route::delete('/data-panen-alt/{id}', [AdminCatchRecordController::class, 'destroy'])->name('data-panen.destroy');
    Route::post('/data-panen-alt/{id}/jadikan-produk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('data-panen.jadikan-produk');
    Route::patch('/data-panen-alt/{id}/publikasikan', [AdminCatchRecordController::class, 'publikasikan'])->name('data-panen.publikasikan');
    Route::patch('/data-panen-alt/{id}/batalkan-publikasi', [AdminCatchRecordController::class, 'batalkanPublikasi'])->name('data-panen.batalkan-publikasi');

    Route::get('/panen', [AdminCatchRecordController::class, 'index'])->name('panen.index');
    Route::post('/panen', [AdminCatchRecordController::class, 'store'])->name('panen.store');
    Route::put('/panen/{id}', [AdminCatchRecordController::class, 'update'])->name('panen.update');
    Route::delete('/panen/{id}', [AdminCatchRecordController::class, 'destroy'])->name('panen.destroy');
    Route::post('/panen/{id}/jadikan-produk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('panen.jadikan-produk');
    Route::patch('/panen/{id}/publikasikan', [AdminCatchRecordController::class, 'publikasikan'])->name('panen.publikasikan');
    Route::patch('/panen/{id}/batalkan-publikasi', [AdminCatchRecordController::class, 'batalkanPublikasi'])->name('panen.batalkan-publikasi');

    Route::get('/master-data/spesies-alt', [AdminMasterDataController::class, 'spesiesIndex'])->name('master-data.spesies');

    Route::get('/pengguna-alt', [AdminUserController::class, 'index'])->name('pengguna.index');
    Route::post('/pengguna-alt', [AdminUserController::class, 'store'])->name('pengguna.store');
    Route::patch('/pengguna-alt/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('pengguna.toggle-status');
});

// Shortcut logout via browser GET URL
Route::get('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout.get');

// Cart Routes
Route::middleware(['auth'])->prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/items', [CartController::class, 'store'])->name('items.store');
    Route::patch('/items/{productId}', [CartController::class, 'update'])->name('items.update');
    Route::delete('/items/{productId}', [CartController::class, 'destroy'])->name('items.destroy');
    Route::delete('/clear', [CartController::class, 'clear'])->name('clear');
});

require __DIR__.'/auth.php';
