<?php

namespace App\Http\Controllers\Nelayan;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NelayanPendapatanController extends Controller
{
    /**
     * Status pesanan yang dihitung sebagai pendapatan (US-25).
     * ASUMSI: 'dikirim' ikut dihitung karena pesanan sudah dibayar.
     * Jika PM hanya ingin 'lunas', ubah menjadi ['lunas'].
     */
    private const STATUS_TERJUAL = ['lunas', 'dikirim'];

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'nelayan', 403);

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $start = $validated['start_date'] ?? null;
        $end = $validated['end_date'] ?? null;

        // Hanya item milik tangkapan nelayan yang login, dari pesanan berstatus terjual.
        // ASUMSI: periode difilter berdasarkan tanggal pesanan dibuat (orders.created_at).
        $items = OrderItem::query()
            ->whereHas('product.catchRecord', fn ($q) => $q->where('user_id', $user->user_id))
            ->whereHas('order', function ($q) use ($start, $end) {
                $q->whereIn('status', self::STATUS_TERJUAL)
                    ->when($start, fn ($q) => $q->whereDate('created_at', '>=', $start))
                    ->when($end, fn ($q) => $q->whereDate('created_at', '<=', $end));
            })
            ->with([
                'product:product_id,catch_id,price_per_kg',
                'product.catchRecord:catch_id,species_id,weight_kg,capture_date',
                'product.catchRecord.species:species_id,name',
            ])
            ->get();

        // AC 1: pendapatan per hasil tangkapan (satu baris per tangkapan/produk).
        $rincian = $items
            ->groupBy('product_id')
            ->map(function ($group) {
                $first = $group->first();
                $catch = $first->product->catchRecord;

                return [
                    'id' => $first->product_id,
                    'spesies' => $catch->species->name ?? '-',
                    'tanggal_tangkap' => $catch->capture_date?->toDateString(),
                    'berat_tangkap_kg' => (float) $catch->weight_kg,
                    'jumlah_terjual_kg' => (float) $group->sum('quantity_kg'),
                    'jumlah_pesanan' => $group->pluck('order_id')->unique()->count(),
                    'harga_per_kg' => (float) $first->product->price_per_kg,
                    'pendapatan' => (float) $group->sum('subtotal'),
                ];
            })
            ->sortByDesc('pendapatan')
            ->values();

        return Inertia::render('Nelayan/Pendapatan/Index', [
            'rincian' => $rincian,
            // AC 2: total pendapatan pada periode yang dipilih.
            'totalPendapatan' => (float) $rincian->sum('pendapatan'),
            'totalTerjualKg' => (float) $rincian->sum('jumlah_terjual_kg'),
            'filters' => ['start_date' => $start, 'end_date' => $end],
        ]);
    }
}