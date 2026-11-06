<?php

use App\Http\Controllers\Admin\AdminCatchRecordController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMasterDataController;
<<<<<<< HEAD
=======
use App\Http\Controllers\Admin\AdminUserController;
>>>>>>> 8d71321f74cbc6d171a16e95ec8c6c300006fc5a
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Dispatch dashboard sesuai 3 role (Admin, Nelayan, Customer)
Route::get('/dashboard', function () {
    $role = auth()->user()?->role;

    return match ($role) {
        'admin' => redirect()->route('admin.dashboard'),
        // Menu Nelayan & Customer disiapkan untuk integrasi pengerjaan teman tim
        'nelayan' => Inertia::render('Dashboard', ['role' => 'nelayan']),
        'customer' => redirect('/'),
        default => Inertia::render('Dashboard'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ---- ADMIN ROUTES ----
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // Data Panen (US-07: Seleksi Hasil Tangkapan Layak Jual)
<<<<<<< HEAD
    // Nama route 'admin.data-panen.index' dipakai sidebar AdminLayout.
    Route::get('/data-panen', [AdminCatchRecordController::class, 'index'])->name('data-panen.index');
    Route::post('/data-panen', [AdminCatchRecordController::class, 'store'])->name('data-panen.store');
    Route::put('/data-panen/{id}', [AdminCatchRecordController::class, 'update'])->name('data-panen.update');
    Route::delete('/data-panen/{id}', [AdminCatchRecordController::class, 'destroy'])->name('data-panen.destroy');
    Route::post('/data-panen/{id}/jadikan-produk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('data-panen.jadikan-produk');

    // US-09 (TAN-38): Mempublikasikan produk ke etalase
    Route::patch('/data-panen/{id}/publikasikan', [AdminCatchRecordController::class, 'publikasikan'])->name('data-panen.publikasikan');
    Route::patch('/data-panen/{id}/batalkan-publikasi', [AdminCatchRecordController::class, 'batalkanPublikasi'])->name('data-panen.batalkan-publikasi');

    // Route alias untuk kompatibilitas kode Apo (admin.panen.*)
    Route::get('/panen', [AdminCatchRecordController::class, 'index'])->name('panen.index');
    Route::post('/panen', [AdminCatchRecordController::class, 'store'])->name('panen.store');
    Route::put('/panen/{id}', [AdminCatchRecordController::class, 'update'])->name('panen.update');
    Route::delete('/panen/{id}', [AdminCatchRecordController::class, 'destroy'])->name('panen.destroy');
    Route::post('/panen/{id}/jadikan-produk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('panen.jadikan-produk');
    Route::patch('/panen/{id}/publikasikan', [AdminCatchRecordController::class, 'publikasikan'])->name('panen.publikasikan');
    Route::patch('/panen/{id}/batalkan-publikasi', [AdminCatchRecordController::class, 'batalkanPublikasi'])->name('panen.batalkan-publikasi');
=======
    Route::get('/data-panen', [AdminCatchRecordController::class, 'index'])->name('admin.panen.index');
    Route::post('/data-panen', [AdminCatchRecordController::class, 'store'])->name('admin.panen.store');
    Route::put('/data-panen/{id}', [AdminCatchRecordController::class, 'update'])->name('admin.panen.update');
    Route::delete('/data-panen/{id}', [AdminCatchRecordController::class, 'destroy'])->name('admin.panen.destroy');
    Route::post('/data-panen/{id}/jadikan-produk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('admin.panen.jadikan-produk');

    // US-09 (TAN-38): Mempublikasikan produk ke etalase
    Route::patch('/data-panen/{id}/publikasikan', [AdminCatchRecordController::class, 'publikasikan'])->name('admin.panen.publikasikan');
    Route::patch('/data-panen/{id}/batalkan-publikasi', [AdminCatchRecordController::class, 'batalkanPublikasi'])->name('admin.panen.batalkan-publikasi');
>>>>>>> 8d71321f74cbc6d171a16e95ec8c6c300006fc5a

    // Alias route tanpa prefix admin (data-panen.* & panen.*)
    Route::get('/data-panen-alt', [AdminCatchRecordController::class, 'index'])->name('data-panen.index');
    Route::patch('/data-panen-alt/{id}/publikasikan', [AdminCatchRecordController::class, 'publikasikan'])->name('data-panen.publikasikan');
    Route::patch('/data-panen-alt/{id}/batalkan-publikasi', [AdminCatchRecordController::class, 'batalkanPublikasi'])->name('data-panen.batalkan-publikasi');
    Route::get('/panen-alt', [AdminCatchRecordController::class, 'index'])->name('panen.index');

    // Master Data — Spesies Ikan (Apo - TAN-27, US-17, US-19)
    Route::get('/master-data/spesies', [AdminMasterDataController::class, 'spesiesIndex'])->name('admin.master-data.spesies');
    Route::post('/master-data/spesies', [AdminMasterDataController::class, 'spesiesStore'])->name('admin.master-data.spesies.store');
    Route::put('/master-data/spesies/{id}', [AdminMasterDataController::class, 'spesiesUpdate'])->name('admin.master-data.spesies.update');
    Route::delete('/master-data/spesies/{id}', [AdminMasterDataController::class, 'spesiesDestroy'])->name('admin.master-data.spesies.destroy');

    // Alias master-data.spesies
    Route::get('/master-data/spesies-alt', [AdminMasterDataController::class, 'spesiesIndex'])->name('master-data.spesies');

    // US-20: Manajemen Pengguna (Menambah akun Nelayan dan Customer)
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('admin.pengguna.index');
    Route::post('/pengguna', [AdminUserController::class, 'store'])->name('admin.pengguna.store');
    Route::patch('/pengguna/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('admin.pengguna.toggle-status');

    // Alias pengguna.*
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

require __DIR__.'/auth.php';
