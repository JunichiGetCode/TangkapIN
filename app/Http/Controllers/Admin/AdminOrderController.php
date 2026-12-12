<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminOrderController extends Controller
{
    private const ALLOWED_STATUSES = ['menunggu_pembayaran', 'lunas', 'dikirim', 'batal'];

    /**
     * Menampilkan daftar pesanan & logistik pengiriman untuk Admin.
     */
    public function index(Request $request): Response
    {
        $statusFilter = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));

        $query = Order::with([
            'customer:user_id,name,email',
            'items.product.catchRecord.species:species_id,name',
            'payment',
        ])->orderByDesc('created_at');

        if ($statusFilter !== 'all' && in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $cleanCode = ltrim(str_ireplace(['#TKP-', '#GTK-'], '', $search), '#');
            $query->where(function ($q) use ($search, $cleanCode) {
                $q->whereHas('customer', function ($cq) use ($search) {
                    $cq->where('name', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                })->orWhere('order_id', 'like', "%{$cleanCode}%");
            });
        }

        $orders = $query->get()
            ->map(fn (Order $order) => $order->toOrderSummary())
            ->values();

        $latestLunasModel = Order::with([
            'customer:user_id,name,email',
            'items.product.catchRecord.species:species_id,name',
            'payment',
        ])
            ->where('status', 'lunas')
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->first();

        $counts = [
            'all' => Order::count(),
            'menunggu_pembayaran' => Order::where('status', 'menunggu_pembayaran')->count(),
            'lunas' => Order::where('status', 'lunas')->count(),
            'dikirim' => Order::where('status', 'dikirim')->count(),
        ];

        return Inertia::render('Admin/Pesanan/Index', [
            'orders' => $orders,
            'latestLunasOrder' => $latestLunasModel?->toOrderSummary(),
            'counts' => $counts,
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Mengubah status pesanan Lunas menjadi Dikirim setelah konfirmasi Admin.
     */
    public function markAsShipped(string $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->status !== 'lunas') {
            return redirect()->back()
                ->with('error', 'Hanya pesanan berstatus Lunas yang dapat ditandai sebagai Dikirim.');
        }

        $order->update(['status' => 'dikirim']);

        return redirect()->back()
            ->with('success', "Pesanan {$order->order_code} berhasil ditandai sebagai Dikirim.");
    }
}
