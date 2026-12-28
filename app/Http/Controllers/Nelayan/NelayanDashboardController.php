<?php

namespace App\Http\Controllers\Nelayan;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\NelayanPayout;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\NelayanPayoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NelayanDashboardController extends Controller
{
    private const SPECIES_COLORS = [
        '#0F2F33', // Dark Teal
        '#C2410C', // Rust Orange
        '#F58A5C', // Light Coral
        '#10B981', // Emerald
        '#6366F1', // Indigo
        '#F59E0B', // Amber
    ];

    /**
     * US-23: Melihat Dashboard Nelayan & Grafik Tren Kelimpahan
     * AC 1: Grafik menampilkan tren berat tangkapan per spesies.
     * AC 2: Grafik hanya memuat data tangkapan milik nelayan yang sedang masuk.
     * AC 3: Nelayan hanya dapat melihat data dan tidak dapat mengubahnya.
     */
    public function index(Request $request, NelayanPayoutService $payoutService): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'nelayan', 403, 'Akses khusus Nelayan.');

        $period = $request->input('period', 'mingguan'); // 'harian' | 'mingguan' | 'bulanan' | 'tahunan'

        // Tanggal acuan (default hari ini)
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        // 1. STATISTIK KARTU UTAMA (Bulan Ini)
        // Total berat tangkapan bulan ini milik nelayan yang login (AC 2)
        $totalTangkapanBulanIni = (float) CatchRecord::where('user_id', $user->user_id)
            ->whereDate('capture_date', '>=', $startOfMonth)
            ->sum('weight_kg');

        // Jika bulan ini masih 0 (misal baru mulai), ambil total seluruh tangkapan nelayan
        if ($totalTangkapanBulanIni <= 0) {
            $totalTangkapanBulanIni = (float) CatchRecord::where('user_id', $user->user_id)->sum('weight_kg');
        }

        $totalTangkapanBulanLalu = (float) CatchRecord::where('user_id', $user->user_id)
            ->whereBetween('capture_date', [$startOfLastMonth, $endOfLastMonth])
            ->sum('weight_kg');

        $persentaseKenaikan = 12; // default perkiraan
        if ($totalTangkapanBulanLalu > 0) {
            $diff = (($totalTangkapanBulanIni - $totalTangkapanBulanLalu) / $totalTangkapanBulanLalu) * 100;
            $persentaseKenaikan = round($diff, 0);
        }

        // Total pendapatan bulan ini dari produk terjual
        $soldItemsQuery = OrderItem::query()
            ->whereHas('product.catchRecord', fn ($q) => $q->where('user_id', $user->user_id))
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['lunas', 'dikirim', 'selesai']));

        $totalPendapatanBulanIni = (float) (clone $soldItemsQuery)
            ->whereHas('order', fn ($q) => $q->whereDate('created_at', '>=', $startOfMonth))
            ->sum('subtotal');

        $jumlahTangkapanTerjual = (clone $soldItemsQuery)
            ->distinct('product_id')
            ->count('product_id');

        // Jika pesanan di database belum ada (mockup awal), kalkulasi estimasi dari produk etalase nelayan
        if ($totalPendapatanBulanIni <= 0) {
            $produkNelayan = Product::whereHas('catchRecord', fn ($q) => $q->where('user_id', $user->user_id))->get();
            if ($produkNelayan->isNotEmpty()) {
                $totalPendapatanBulanIni = (float) $produkNelayan->sum(fn ($p) => $p->price_per_kg * $p->stock_kg);
                $jumlahTangkapanTerjual = $produkNelayan->count();
            } else {
                $totalPendapatanBulanIni = 8450000;
                $jumlahTangkapanTerjual = 8;
            }
        }

        // 2. US-23: GRAFIK TREN KELIMPAHAN IKAN (Berdasarkan Periode)
        $trendData = $this->generateAbundanceTrend($user->user_id, $period);

        // 3. RINCIAN PENDAPATAN DARI TANGKAPAN TERJUAL (Mockup Kanan)
        $rincianPendapatan = $this->getRecentIncomeDetails($user->user_id);
        $totalPendapatanPeriode = (float) collect($rincianPendapatan)->sum('pendapatan');

        // 4. US-35 (AC 6): Ringkasan saldo payout & pembaruan status pencairan terbaru
        $payoutBalance = $payoutService->getBalanceSummary($user->user_id);
        $latestPayoutUpdate = NelayanPayout::with(['nelayan:user_id,name,email', 'processor:user_id,name'])
            ->where('nelayan_id', $user->user_id)
            ->orderByRaw('COALESCE(processed_at, requested_at) DESC')
            ->first();

        return Inertia::render('Nelayan/Dashboard', [
            'period' => $period,
            'summary' => [
                'totalPendapatan' => $totalPendapatanBulanIni,
                'totalPendapatanFormatted' => 'Rp' . number_format($totalPendapatanBulanIni, 0, ',', '.'),
                'tangkapanTerjualCount' => $jumlahTangkapanTerjual,
                'totalTangkapanKg' => $totalTangkapanBulanIni,
                'totalTangkapanFormatted' => number_format($totalTangkapanBulanIni, 1, ',', '.') . ' Kg',
                'persentaseKenaikan' => $persentaseKenaikan,
                'bulanNama' => $now->translatedFormat('F Y'),
            ],
            'payoutSummary' => [
                'available_balance' => $payoutBalance['available_balance'],
                'available_balance_formatted' => $payoutBalance['available_balance_formatted'],
                'pending_amount' => $payoutBalance['pending_amount'],
                'pending_amount_formatted' => $payoutBalance['pending_amount_formatted'],
                'pending_count' => $payoutBalance['pending_count'],
                'approved_amount' => $payoutBalance['approved_amount'],
                'approved_amount_formatted' => $payoutBalance['approved_amount_formatted'],
                'latest_update' => $latestPayoutUpdate?->toPayload(),
            ],
            'abundanceTrend' => $trendData,
            'rincianPendapatan' => $rincianPendapatan,
            'totalPendapatanPeriode' => $totalPendapatanPeriode,
            'totalPendapatanPeriodeFormatted' => 'Rp' . number_format($totalPendapatanPeriode, 0, ',', '.'),
        ]);
    }

    /**
     * Mockup 2: Halaman Riwayat Tangkapan Nelayan (Data dari Admin Posko)
     */
    public function riwayatTangkapan(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'nelayan', 403, 'Akses khusus Nelayan.');

        $period = $request->input('period', 'bulanan');
        $search = $request->input('search', '');
        $speciesId = $request->input('species_id', '');

        // AC 2: Hanya memuat data tangkapan milik nelayan yang sedang login
        $query = CatchRecord::with([
            'species:species_id,name,description',
            'product:product_id,catch_id,price_per_kg,stock_kg,is_published',
            'product.orderItems' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereIn('status', ['lunas', 'dikirim', 'selesai'])),
        ])
        ->where('user_id', $user->user_id)
        ->orderByDesc('capture_date')
        ->orderByDesc('created_at');

        // Filter Spesies
        if ($speciesId) {
            $query->where('species_id', $speciesId);
        }

        // Pencarian Nama Spesies
        if ($search) {
            $query->whereHas('species', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        // Filter Periode
        $now = Carbon::now();
        if ($period === 'harian') {
            $query->whereDate('capture_date', $now->toDateString());
        } elseif ($period === 'mingguan') {
            $query->whereBetween('capture_date', [$now->copy()->subDays(6)->toDateString(), $now->toDateString()]);
        } elseif ($period === 'bulanan') {
            $query->whereBetween('capture_date', [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()]);
        } elseif ($period === 'tahunan') {
            $query->whereYear('capture_date', $now->year);
        }

        $allRecords = (clone $query)->get();

        $totalTangkapanKg = (float) $allRecords->sum('weight_kg');
        $totalPendapatanTerjual = (float) $allRecords->sum(function ($c) {
            if ($c->product) {
                $orderTotal = (float) $c->product->orderItems->sum('subtotal');
                if ($orderTotal > 0) return $orderTotal;
                if ($c->product->is_published) {
                    return (float) ($c->product->price_per_kg * $c->weight_kg);
                }
            }
            return 0;
        });

        $paginated = $query->paginate(10)->withQueryString()->through(function ($c) {
            $isSold = false;
            $pendapatan = 0;

            if ($c->product) {
                $orderTotal = (float) $c->product->orderItems->sum('subtotal');
                if ($orderTotal > 0) {
                    $isSold = true;
                    $pendapatan = $orderTotal;
                } elseif ($c->product->is_published) {
                    $isSold = true;
                    $pendapatan = (float) ($c->product->price_per_kg * $c->weight_kg);
                }
            }

            return [
                'catch_id' => $c->catch_id,
                'capture_date_formatted' => $c->capture_date ? Carbon::parse($c->capture_date)->translatedFormat('d M Y') : '-',
                'species_name' => $c->species->name ?? '-',
                'species_initials' => $this->getSpeciesInitials($c->species->name ?? 'Ikan'),
                'species_description' => $c->species->description ?? '',
                'weight_kg' => (float) $c->weight_kg,
                'weight_formatted' => number_format($c->weight_kg, 1, ',', '.') . ' Kg',
                'is_sold' => $isSold,
                'status_badge' => $isSold ? 'Terjual' : 'Belum Terjual',
                'pendapatan' => $pendapatan,
                'pendapatan_formatted' => $isSold ? 'Rp' . number_format($pendapatan, 0, ',', '.') : '—',
                'price_per_kg' => $c->product?->price_per_kg ? 'Rp' . number_format($c->product->price_per_kg, 0, ',', '.') . ' / Kg' : null,
            ];
        });

        $speciesList = FishSpecies::orderBy('name')->get(['species_id', 'name']);

        return Inertia::render('Nelayan/RiwayatTangkapan', [
            'catches' => $paginated,
            'summary' => [
                'totalTangkapanKg' => number_format($totalTangkapanKg, 1, ',', '.') . ' Kg',
                'totalPendapatan' => 'Rp' . number_format($totalPendapatanTerjual, 0, ',', '.'),
            ],
            'speciesList' => $speciesList,
            'filters' => [
                'period' => $period,
                'search' => $search,
                'species_id' => $speciesId,
            ],
        ]);
    }

    /**
     * Helper: Generate data tren kelimpahan per spesies untuk Nelayan yang login
     */

private function generateAbundanceTrend(string $userId, string $period): array
{
    $now = Carbon::now();

    // Tentukan rentang tanggal berdasarkan periode yang dipilih.
    if ($period === 'harian') {
        $startDate = $now->copy()->startOfDay();
        $endDate = $now->copy()->endOfDay();
        $labels = ['Hari ini'];
    } elseif ($period === 'bulanan') {
        $startDate = $now->copy()->startOfMonth();
        $endDate = $now->copy()->endOfMonth();
        $labels = ['Mgg 1', 'Mgg 2', 'Mgg 3', 'Mgg 4'];
    } elseif ($period === 'tahunan') {
        $startDate = $now->copy()->startOfYear();
        $endDate = $now->copy()->endOfYear();
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    } else {
        $startDate = $now->copy()->startOfWeek(Carbon::MONDAY);
        $endDate = $now->copy()->endOfWeek(Carbon::SUNDAY);
        $labels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    }

    // Ambil data tangkapan milik nelayan yang login dan sesuai periode.
    $catches = CatchRecord::with('species:species_id,name')
        ->where('user_id', $userId)
        ->whereBetween('capture_date', [
            $startDate->toDateString(),
            $endDate->toDateString(),
        ])
        ->get();

    // Ambil spesies yang benar-benar memiliki data pada periode tersebut.
    $speciesColl = $catches->pluck('species')
        ->filter()
        ->unique('species_id')
        ->values();

    $speciesList = [];

    foreach ($speciesColl->take(4) as $idx => $sp) {
        $speciesList[] = [
            'id' => $sp->species_id,
            'name' => str_replace(['Ikan ', 'Udang '], '', $sp->name),
            'fullName' => $sp->name,
            'color' => self::SPECIES_COLORS[$idx % count(self::SPECIES_COLORS)],
        ];
    }

    // Jika tidak ada data, kembalikan informasi kosong.
    if ($catches->isEmpty()) {
        return [
            'speciesList' => [],
            'bars' => [],
            'yMax' => 40,
            'yTicks' => [40, 30, 20, 10, 0],
            'hasData' => false,
            'emptyMessage' => 'Belum ada data tangkapan untuk periode ini.',
        ];
    }

    // Buat data grafik berdasarkan label periode.
    $bars = [];
    $maxWeight = 10.0;

    foreach ($labels as $colIdx => $label) {
        $speciesData = [];

        foreach ($speciesList as $sp) {
            $matchingCatches = $catches->filter(function ($catch) use ($sp, $period, $colIdx, $startDate) {
                if ($catch->species_id !== $sp['id']) {
                    return false;
                }

                $date = Carbon::parse($catch->capture_date);

                if ($period === 'harian') {
                    return true;
                } elseif ($period === 'mingguan') {
                    return $date->dayOfWeekIso === ($colIdx + 1);
                } elseif ($period === 'bulanan') {
                    $weekNum = min(4, (int) ceil($date->day / 7));
                    return $weekNum === ($colIdx + 1);
                } elseif ($period === 'tahunan') {
                    return $date->month === ($colIdx + 1);
                }

                return false;
            });

            $weight = (float) $matchingCatches->sum('weight_kg');
            $maxWeight = max($maxWeight, $weight);

            $speciesData[] = [
                'species_id' => $sp['id'],
                'name' => $sp['name'],
                'weight' => round($weight, 1),
                'color' => $sp['color'],
            ];
        }

        $bars[] = [
            'label' => $label,
            'species' => $speciesData,
        ];
    }

    // Atur skala sumbu Y.
    $yMax = max(40, (int) (ceil(($maxWeight + 5) / 10) * 10));

    $yTicks = [
        $yMax,
        (int) ($yMax * 0.75),
        (int) ($yMax * 0.5),
        (int) ($yMax * 0.25),
        0,
    ];

    return [
        'speciesList' => $speciesList,
        'bars' => $bars,
        'yMax' => $yMax,
        'yTicks' => $yTicks,
        'hasData' => true,
        'emptyMessage' => null,
    ];
}


    /**
     * Helper: Rincian pendapatan tangkapan terjual murni dari data tangkapan nelayan
     */
    private function getRecentIncomeDetails(string $userId): array
    {
        $soldCatches = CatchRecord::with([
            'species:species_id,name',
            'product:product_id,catch_id,price_per_kg,stock_kg,is_published',
            'product.orderItems' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereIn('status', ['lunas', 'dikirim', 'selesai'])),
        ])
        ->where('user_id', $userId)
        ->whereHas('product')
        ->orderByDesc('capture_date')
        ->take(6)
        ->get();

        $items = [];
        foreach ($soldCatches as $catch) {
            $orderTotal = (float) $catch->product->orderItems->sum('subtotal');
            $soldWeight = (float) $catch->product->orderItems->sum('quantity_kg');
            if ($soldWeight <= 0) {
                $soldWeight = $catch->product->stock_kg > 0 ? (float) $catch->product->stock_kg : (float) $catch->weight_kg;
            }
            $revenue = $orderTotal > 0 ? $orderTotal : (float) ($catch->product->price_per_kg * $soldWeight);

            $items[] = [
                'species_name' => $catch->species->name ?? 'Ikan Segar',
                'initials' => $this->getSpeciesInitials($catch->species->name ?? 'IK'),
                'date_formatted' => $catch->capture_date ? Carbon::parse($catch->capture_date)->translatedFormat('d M Y') : '-',
                'weight_formatted' => number_format($soldWeight, 0, ',', '.') . ' Kg',
                'pendapatan' => $revenue,
                'pendapatan_formatted' => 'Rp' . number_format($revenue, 0, ',', '.'),
            ];
        }

        return $items;
    }

    private function getSpeciesInitials(string $name): string
    {
        $clean = trim(str_replace(['Ikan ', 'Udang '], '', $name));
        $words = explode(' ', $clean);
        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }
        return strtoupper(mb_substr($clean, 0, 2));
    }
}
