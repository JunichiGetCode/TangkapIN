
<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\DataPanenController;
use App\Http\Controllers\Admin\ProductController;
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

    // US-02: Data Panen — CRUD dengan pemilihan nelayan
    Route::get('/data-panen', [DataPanenController::class, 'index'])->name('data-panen.index');
    Route::post('/data-panen', [DataPanenController::class, 'store'])->name('data-panen.store');
    Route::put('/data-panen/{id}', [DataPanenController::class, 'update'])->name('data-panen.update');
    Route::delete('/data-panen/{id}', [DataPanenController::class, 'destroy'])->name('data-panen.destroy');

    // US-10: Etalase Produk
    Route::get('/etalase', [ProductController::class, 'index'])->name('products.index');
    Route::put('/etalase/{productId}', [ProductController::class, 'update'])->name('products.update');
});

// Shortcut logout via browser GET URL
Route::get('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout.get');

require __DIR__.'/auth.php';
