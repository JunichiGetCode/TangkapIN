<?php

use App\Http\Controllers\Admin\AdminCatchRecordController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMasterDataController;
use App\Http\Controllers\Admin\DataPanenController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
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
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

<<<<<<< HEAD
    // US-01 & US-02: Data Panen — CRUD dengan pemilihan nelayan
    Route::get('/data-panen', [DataPanenController::class, 'index'])->name('data-panen.index');
    Route::post('/data-panen', [DataPanenController::class, 'store'])->name('data-panen.store');
    Route::put('/data-panen/{id}', [DataPanenController::class, 'update'])->name('data-panen.update');
    Route::delete('/data-panen/{id}', [DataPanenController::class, 'destroy'])->name('data-panen.destroy');
=======
    // Data Panen (US-07: Seleksi Hasil Tangkapan Layak Jual)
    Route::get('/data-panen', [AdminCatchRecordController::class, 'index'])->name('admin.panen.index');
    Route::post('/data-panen', [AdminCatchRecordController::class, 'store'])->name('admin.panen.store');
    Route::put('/data-panen/{id}', [AdminCatchRecordController::class, 'update'])->name('admin.panen.update');
    Route::delete('/data-panen/{id}', [AdminCatchRecordController::class, 'destroy'])->name('admin.panen.destroy');
    Route::post('/data-panen/{id}/jadikan-produk', [AdminCatchRecordController::class, 'jadikanProduk'])->name('admin.panen.jadikan-produk');
>>>>>>> 962d530 (TAN-35: Menyeleksi hasil tangkapan layak jual)

    // Route alias untuk kompatibilitas kode Apo (admin.panen.*)
    Route::get('/panen', [AdminCatchRecordController::class, 'index'])->name('panen.index');
    Route::post('/panen', [AdminCatchRecordController::class, 'store'])->name('panen.store');
    Route::put('/panen/{id}', [AdminCatchRecordController::class, 'update'])->name('panen.update');
    Route::delete('/panen/{id}', [AdminCatchRecordController::class, 'destroy'])->name('panen.destroy');

    // Master Data — Spesies Ikan (Apo - TAN-27)
    Route::get('/master-data/spesies', [AdminMasterDataController::class, 'spesiesIndex'])->name('master-data.spesies');
    Route::post('/master-data/spesies', [AdminMasterDataController::class, 'spesiesStore'])->name('master-data.spesies.store');
    Route::put('/master-data/spesies/{id}', [AdminMasterDataController::class, 'spesiesUpdate'])->name('master-data.spesies.update');
    Route::delete('/master-data/spesies/{id}', [AdminMasterDataController::class, 'spesiesDestroy'])->name('master-data.spesies.destroy');
});

// Shortcut logout via browser GET URL
Route::get('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout.get');

require __DIR__.'/auth.php';
