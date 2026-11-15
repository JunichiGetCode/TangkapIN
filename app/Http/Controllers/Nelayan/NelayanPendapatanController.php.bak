<?php

namespace App\Http\Controllers\Nelayan;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NelayanPendapatanController extends Controller
{
    /**
     * Status pesanan yang dihitung sebagai pendapatan (US-25: pesanan lunas).
     */
    private const STATUS_TERJUAL = ['lunas'];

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

        $query = OrderItem::query()
            ->whereHas('product.catchRecord', fn ($q) => $q->where('user_id', $user->user_id))
            ->whereHas('order', function ($q) use ($start, $end) {
                $q->whereIn('status', self::STATUS_TERJUAL)
                    ->when($start, fn ($q) => $q->whereDate('created_at', '>=', $start))
                    ->when($end, fn ($q) => $q->whereDate('created_at', '<=', $end));
            });

        $totalPendapatan = (clone $query)->sum('subtotal');

        $items = $query
            ->with([
                'order:order_id,created_at',
                'product:product_id,catch_id,price_per_kg',
                'product.catchRecord:catch_id,species_id,capture_date',
                'product.catchRecord.species:species_id,name',
            ])
            ->get()
            ->sortByDesc(fn ($item) => $item->order->created_at)
            ->values()
            ->map(fn ($item) => [
                'id' => $item->order_item_id,
                'tanggal_pesanan' => $item->order->created_at->toDateString(),
                'tanggal_tangkap' => $item->product->catchRecord->capture_date?->toDateString(),
                'spesies' => $item->product->catchRecord->species->name ?? '-',
                'quantity_kg' => $item->quantity_kg,
                'harga_per_kg' => $item->product->price_per_kg,
                'subtotal' => $item->subtotal,
            ]);

        return Inertia::render('Nelayan/Pendapatan/Index', [
            'items' => $items,
            'totalPendapatan' => (float) $totalPendapatan,
            'filters' => ['start_date' => $start, 'end_date' => $end],
        ]);
    }
}