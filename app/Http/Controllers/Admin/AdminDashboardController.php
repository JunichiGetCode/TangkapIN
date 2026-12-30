<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\EconomicReportPreset;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'period_type' => [
                'sometimes',
                'required',
                'in:daily,weekly,monthly,yearly',
            ],
            'reference_date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
            ],
        ]);

        $now = Carbon::now();

        // ---- FILTER PERIODE EVALUASI EKONOMI ----

        $periodType = $validated['period_type'] ?? 'monthly';

        $referenceDate = Carbon::parse(
            $validated['reference_date'] ?? $now->toDateString()
        );

        [$periodStart, $periodEnd] = match ($periodType) {
            'daily' => [
                $referenceDate->copy()->startOfDay(),
                $referenceDate->copy()->endOfDay(),
            ],
            'weekly' => [
                $referenceDate->copy()->startOfWeek(Carbon::MONDAY),
                $referenceDate->copy()->endOfWeek(Carbon::SUNDAY),
            ],
            'yearly' => [
                $referenceDate->copy()->startOfYear(),
                $referenceDate->copy()->endOfYear(),
            ],
            default => [
                $referenceDate->copy()->startOfMonth(),
                $referenceDate->copy()->endOfMonth(),
            ],
        };

        // ---- STATISTIK KARTU DASHBOARD LAMA ----

        $startOfMonth = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $now->copy()->subMonth()->endOfMonth();

        $totalPanenBulanIni = CatchRecord::whereBetween(
            'capture_date',
            [$startOfMonth->toDateString(), $now->toDateString()]
        )->sum('weight_kg');

        $totalPanenBulanLalu = CatchRecord::whereBetween(
            'capture_date',
            [
                $lastMonthStart->toDateString(),
                $lastMonthEnd->toDateString(),
            ]
        )->sum('weight_kg');

        $panenPersentase = $totalPanenBulanLalu > 0
            ? round(
                (($totalPanenBulanIni - $totalPanenBulanLalu)
                    / $totalPanenBulanLalu) * 100,
                1
            )
            : 0;

        $produkTayang = Product::where('is_published', true)->count();

        $stokHampirHabis = Product::where('is_published', true)
            ->where('stock_kg', '<=', 5)
            ->count();

        $pesananLunasPerluProses = Order::where('status', 'lunas')->count();

        $totalPenggunaAktif = User::where('status', 'active')->count();

        $totalNelayan = User::where('status', 'active')
            ->where('role', 'nelayan')
            ->count();

        $totalCustomer = User::where('status', 'active')
            ->where('role', 'customer')
            ->count();

        // ---- DATA PANEN TERBARU ----

        $panenTerbaru = CatchRecord::with([
            'user:user_id,name',
            'species:species_id,name',
        ])
            ->orderByDesc('capture_date')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'catch_id' => $c->catch_id,
                'spesies' => $c->species->name ?? '-',
                'nelayan' => $c->user->name ?? '-',
                'berat' => number_format($c->weight_kg, 0, ',', '.') . ' Kg',
                'tanggal' => Carbon::parse($c->capture_date)
                    ->translatedFormat('d M Y'),
            ]);

        // ---- PESANAN MASUK (LUNAS) ----

        $pesananMasuk = Order::with([
            'customer:user_id,name',
        ])
            ->where('status', 'lunas')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Order $o) => [
                'order_id' => $o->order_id,
                'id_order' => $o->order_code,
                'customer' => $o->customer->name ?? '-',
                'total' => 'Rp' . number_format(
                    $o->total_amount,
                    0,
                    ',',
                    '.'
                ),
                'status' => $o->status,
            ]);

        $jumlahLunasBaru = Order::where('status', 'lunas')
            ->where('created_at', '>=', $now->copy()->startOfDay())
            ->count();

        // ---- EVALUASI EKONOMI TAN-47 ----

        // 1. Agregasi panen berdasarkan tanggal tangkapan.
        $panenPerTanggal = CatchRecord::query()
            ->whereBetween('capture_date', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->selectRaw(
                'capture_date as report_date, SUM(weight_kg) as total'
            )
            ->groupBy('capture_date')
            ->pluck('total', 'report_date');

        // 2. Ambil waktu pembayaran berhasil.
        // MIN() mencegah satu pesanan dihitung berulang apabila
        // terdapat lebih dari satu record pembayaran untuk pesanan itu.
        $paidOrders = DB::table('payments')
            ->select('order_id')
            ->selectRaw('MIN(paid_at) as paid_at')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [
                $periodStart->copy()->startOfDay()->toDateTimeString(),
                $periodEnd->copy()->endOfDay()->toDateTimeString(),
            ])
            ->groupBy('order_id');

        // 3. Agregasi volume penjualan.
        // Hanya pesanan yang sudah dibayar yang dihitung.
        // Status dikirim juga termasuk karena sebelumnya telah lunas.
        $penjualanPerTanggal = DB::table('order_items')
            ->join(
                'orders',
                'order_items.order_id',
                '=',
                'orders.order_id'
            )
            ->joinSub(
                $paidOrders,
                'paid_orders',
                function ($join) {
                    $join->on(
                        'orders.order_id',
                        '=',
                        'paid_orders.order_id'
                    );
                }
            )
            ->whereIn('orders.status', ['lunas', 'dikirim'])
            ->selectRaw(
                'DATE(paid_orders.paid_at) as report_date,
                SUM(order_items.quantity_kg) as total'
            )
            ->groupByRaw('DATE(paid_orders.paid_at)')
            ->pluck('total', 'report_date');

        // ---- PEMBENTUKAN BUCKET GRAFIK ----

        $bucketKeys = [];
        $chartLabels = [];

        if ($periodType === 'daily') {
            $bucketKeys[] = $referenceDate->toDateString();
            $chartLabels[] = $referenceDate->translatedFormat('d M Y');

        } elseif ($periodType === 'weekly') {
            $cursor = $periodStart->copy();

            while ($cursor->lte($periodEnd)) {
                $bucketKeys[] = $cursor->toDateString();
                $chartLabels[] = $cursor->translatedFormat('D, d M');

                $cursor->addDay();
            }

        } elseif ($periodType === 'monthly') {
            for ($week = 1; $week <= 5; $week++) {
                $bucketKeys[] = 'week_' . $week;
                $chartLabels[] = 'Pekan ' . $week;
            }

        } else {
            for ($month = 1; $month <= 12; $month++) {
                $monthDate = $periodStart->copy()
                    ->startOfYear()
                    ->month($month);

                $bucketKeys[] = $monthDate->format('Y-m');
                $chartLabels[] = $monthDate->translatedFormat('M');
            }
        }

        $panenBuckets = array_fill(
            0,
            count($bucketKeys),
            0.0
        );

        $penjualanBuckets = array_fill(
            0,
            count($bucketKeys),
            0.0
        );

        $bucketIndex = array_flip($bucketKeys);

        $resolveBucket = function ($date) use ($periodType) {
            $date = Carbon::parse($date);

            return match ($periodType) {
                'monthly' => 'week_' . (int) ceil($date->day / 7),
                'yearly' => $date->format('Y-m'),
                default => $date->toDateString(),
            };
        };

        foreach ($panenPerTanggal as $date => $total) {
            $key = $resolveBucket($date);

            if (isset($bucketIndex[$key])) {
                $index = $bucketIndex[$key];
                $panenBuckets[$index] += (float) $total;
            }
        }

        foreach ($penjualanPerTanggal as $date => $total) {
            $key = $resolveBucket($date);

            if (isset($bucketIndex[$key])) {
                $index = $bucketIndex[$key];
                $penjualanBuckets[$index] += (float) $total;
            }
        }

        $panenBuckets = array_map(
            fn ($value) => round($value, 2),
            $panenBuckets
        );

        $penjualanBuckets = array_map(
            fn ($value) => round($value, 2),
            $penjualanBuckets
        );

        // ---- TOTAL DAN RASIO SERAPAN ----

        $totalPanen = round(array_sum($panenBuckets), 2);
        $totalPenjualan = round(array_sum($penjualanBuckets), 2);

        $rasioSerapan = $totalPanen > 0
            ? round(($totalPenjualan / $totalPanen) * 100, 2)
            : null;

        // ---- PRESET LAPORAN ----

        $presets = EconomicReportPreset::with([
            'creator:user_id,name',
        ])
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (EconomicReportPreset $preset) => [
                'preset_id' => $preset->preset_id,
                'name' => $preset->name,
                'period_type' => $preset->period_type,
                'reference_date' => $preset->reference_date->format('Y-m-d'),
                'created_by' => $preset->created_by,
                'creator_name' => $preset->creator->name ?? 'Admin',
            ]);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'totalPanen' => number_format(
                    $totalPanenBulanIni,
                    0,
                    ',',
                    '.'
                ),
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

            // Grafik sekarang mengikuti filter TAN-47.
            'chart' => [
                'labels' => $chartLabels,
                'panen' => $panenBuckets,
                'penjualan' => $penjualanBuckets,
            ],

            'economicReport' => [
                'period_type' => $periodType,
                'reference_date' => $referenceDate->toDateString(),
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'total_panen' => $totalPanen,
                'total_penjualan' => $totalPenjualan,
                'rasio_serapan' => $rasioSerapan,
                'has_data' => $totalPanen > 0 || $totalPenjualan > 0,
            ],

            'presets' => $presets,

            'tanggalHariIni' => $now->translatedFormat('l, d F Y'),
        ]);
    }
}
