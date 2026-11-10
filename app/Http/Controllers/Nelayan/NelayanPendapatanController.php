<?php

namespace App\Http\Controllers\Nelayan;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NelayanPendapatanController extends Controller
{
    /**
     * Status pesanan yang dihitung sebagai pendapatan (US-25).
     */
    private const STATUS_TERJUAL = ['lunas', 'dikirim', 'selesai'];

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'nelayan', 403, 'Akses khusus Nelayan.');

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $start = $validated['start_date'] ?? null;
        $end = $validated['end_date'] ?? null;

        // AC #2: Ambil data hasil tangkapan milik nelayan yang login
        $catchesQuery = CatchRecord::query()
            ->where('user_id', $user->user_id)
            ->with([
                'species:species_id,name',
                'product:product_id,catch_id,price_per_kg,stock_kg,is_published',
                'product.orderItems' => function ($q) {
                    $q->whereHas('order', fn ($oq) => $oq->whereIn('status', self::STATUS_TERJUAL));
                },
            ])
            ->when($start, fn ($q) => $q->whereDate('capture_date', '>=', $start))
            ->when($end, fn ($q) => $q->whereDate('capture_date', '<=', $end))
            ->orderByDesc('capture_date');

        $catches = $catchesQuery->get();

        // AC #1: Rincian pendapatan per hasil tangkapan nelayan
        $rincian = $catches
            ->filter(fn ($c) => $c->product !== null) // Tangkapan yang sudah dinilai/diberi harga oleh admin posko
            ->map(function ($c) {
                $product = $c->product;
                $orderItems = $product->orderItems;
                $hasOrders = $orderItems && $orderItems->isNotEmpty();

                $jumlahTerjualKg = $hasOrders
                    ? (float) $orderItems->sum('quantity_kg')
                    : (float) ($product->stock_kg > 0 ? $product->stock_kg : $c->weight_kg);

                $jumlahPesanan = $hasOrders
                    ? $orderItems->pluck('order_id')->unique()->count()
                    : 1;

                $hargaPerKg = (float) $product->price_per_kg;

                $pendapatan = $hasOrders
                    ? (float) $orderItems->sum('subtotal')
                    : (float) ($hargaPerKg * $jumlahTerjualKg);

                return [
                    'id' => $product->product_id,
                    'catch_id' => $c->catch_id,
                    'spesies' => $c->species->name ?? '-',
                    'tanggal_tangkap' => $c->capture_date ? Carbon::parse($c->capture_date)->toDateString() : '-',
                    'berat_tangkap_kg' => (float) $c->weight_kg,
                    'jumlah_terjual_kg' => $jumlahTerjualKg,
                    'jumlah_pesanan' => $jumlahPesanan,
                    'harga_per_kg' => $hargaPerKg,
                    'pendapatan' => $pendapatan,
                ];
            })
            ->sortByDesc('tanggal_tangkap')
            ->values();

        return Inertia::render('Nelayan/Pendapatan/Index', [
            'rincian' => $rincian,
            // AC #2: total pendapatan pada periode yang dipilih.
            'totalPendapatan' => (float) $rincian->sum('pendapatan'),
            'totalTerjualKg' => (float) $rincian->sum('jumlah_terjual_kg'),
            'filters' => ['start_date' => $start, 'end_date' => $end],
        ]);
    }
}
