<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $now->copy()->subMonth()->endOfMonth();

        // ---- STATISTIK KARTU ----

        // 1. Total Panen Bulan Ini (KG)
        $totalPanenBulanIni = CatchRecord::whereBetween('capture_date', [$startOfMonth, $now])->sum('weight_kg');
        $totalPanenBulanLalu = CatchRecord::whereBetween('capture_date', [$lastMonthStart, $lastMonthEnd])->sum('weight_kg');
        $panenPersentase = $totalPanenBulanLalu > 0
            ? round((($totalPanenBulanIni - $totalPanenBulanLalu) / $totalPanenBulanLalu) * 100, 1)
            : 0;

        // 2. Produk Tayang di Etalase
        $produkTayang = Product::where('is_published', true)->count();
        $stokHampirHabis = Product::where('is_published', true)->where('stock_kg', '<=', 5)->count();

        // 3. Pesanan Lunas Perlu Diproses
        $pesananLunasPerluProses = Order::where('status', 'lunas')->count();

        // 4. Pengguna Aktif
        $totalPenggunaAktif = User::where('status', 'active')->count();
        $totalNelayan = User::where('status', 'active')->where('role', 'nelayan')->count();
        $totalCustomer = User::where('status', 'active')->where('role', 'customer')->count();

        // ---- DATA PANEN TERBARU ----
        $panenTerbaru = CatchRecord::with(['user:user_id,name', 'species:species_id,name'])
            ->orderByDesc('capture_date')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'catch_id' => $c->catch_id,
                'spesies' => $c->species->name ?? '-',
                'nelayan' => $c->user->name ?? '-',
                'berat' => number_format($c->weight_kg, 0, ',', '.') . ' Kg',
                'tanggal' => Carbon::parse($c->capture_date)->translatedFormat('d M Y'),
            ]);

        // ---- PESANAN MASUK (LUNAS) ----
        $pesananMasuk = Order::with(['customer:user_id,name'])
            ->where('status', 'lunas')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($o) => [
                'order_id' => $o->order_id,
                'id_order' => '#TKP-' . str_pad(substr($o->order_id, -4), 4, '0', STR_PAD_LEFT),
                'customer' => $o->customer->name ?? '-',
                'total' => 'Rp' . number_format($o->total_amount, 0, ',', '.'),
                'status' => $o->status,
            ]);

        $jumlahLunasBaru = Order::where('status', 'lunas')
            ->where('created_at', '>=', $now->copy()->startOfDay())
            ->count();

        // ---- GRAFIK PANEN VS PENJUALAN PER MINGGU ----
        $chartLabels = [];
        $chartPanen = [];
        $chartPenjualan = [];

        for ($i = 0; $i < 4; $i++) {
            $weekStart = $startOfMonth->copy()->addWeeks($i);
            $weekEnd = $weekStart->copy()->addDays(6);

            if ($weekEnd->greaterThan($now)) {
                $weekEnd = $now->copy();
            }

            $chartLabels[] = 'Minggu ' . ($i + 1);

            $chartPanen[] = (float) CatchRecord::whereBetween('capture_date', [
                $weekStart->toDateString(),
                $weekEnd->toDateString(),
            ])->sum('weight_kg');

            $chartPenjualan[] = (float) DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.order_id')
                ->where('orders.status', '!=', 'batal')
                ->whereBetween('orders.created_at', [$weekStart, $weekEnd])
                ->sum('order_items.quantity_kg');
        }

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'totalPanen' => number_format($totalPanenBulanIni, 0, ',', '.'),
                'panenPersentase' => $panenPersentase,
                'produkTayang' => $produkTayang,
                'stokHampirHabis' => $stokHampirHabis,
                'pesananLunas' => $pesananLunasPerluProses,
                'penggunaAktif' => $totalPenggunaAktif,
                'totalNelayan' => $totalNelayan,
                'totalCustomer' => $totalCustomer,
            ],
            'panenTerbaru' => $panenTerbaru,
            'pesananMasuk' => $pesananMasuk,
            'jumlahLunasBaru' => $jumlahLunasBaru,
            'chart' => [
                'labels' => $chartLabels,
                'panen' => $chartPanen,
                'penjualan' => $chartPenjualan,
            ],
            'tanggalHariIni' => $now->translatedFormat('l, d F Y'),
        ]);
    }
}
