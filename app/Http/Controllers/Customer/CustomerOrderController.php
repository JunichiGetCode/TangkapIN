<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerOrderController extends Controller
{
    private const ALLOWED_STATUSES = ['menunggu_pembayaran', 'lunas', 'dikirim'];

    /**
     * Menampilkan halaman Riwayat Pesanan milik Customer yang sedang login.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'customer', 403, 'Akses khusus Customer.');

        $statusFilter = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));

        $baseQuery = Order::where('customer_id', $user->user_id);

        $query = (clone $baseQuery)
            ->with([
                'customer:user_id,name,email',
                'items.product.catchRecord.species:species_id,name',
                'payment',
            ])
            ->orderByDesc('created_at');

        if ($statusFilter !== 'all' && in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $cleanCode = ltrim(str_ireplace(['#TKP-', '#GTK-'], '', $search), '#');
            $query->where(function ($q) use ($search, $cleanCode) {
                $q->where('order_id', 'like', "%{$cleanCode}%")
                  ->orWhereHas('items.product.catchRecord.species', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $orders = $query->get()
            ->map(fn (Order $order) => $order->toOrderSummary())
            ->values();

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'menunggu_pembayaran' => (clone $baseQuery)->where('status', 'menunggu_pembayaran')->count(),
            'lunas' => (clone $baseQuery)->where('status', 'lunas')->count(),
            'dikirim' => (clone $baseQuery)->where('status', 'dikirim')->count(),
        ];

        return Inertia::render('Customer/Pesanan/Index', [
            'orders' => $orders,
            'counts' => $counts,
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Menampilkan halaman Detail & Pelacakan Status Pesanan milik Customer (US-32 AC 2 & AC 3).
     */
    public function show(Request $request, string $id): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'customer', 403, 'Akses khusus Customer.');

        $order = Order::with([
            'customer:user_id,name,email',
            'items.product.catchRecord.species:species_id,name',
            'payment',
        ])
            ->where('order_id', $id)
            ->where('customer_id', $user->user_id)
            ->firstOrFail();

        return Inertia::render('Customer/Pesanan/Show', [
            'order' => $order->toOrderSummary(),
        ]);
    }
}
