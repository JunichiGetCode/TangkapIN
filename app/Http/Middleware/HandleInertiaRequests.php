<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'cartCount' => fn () => $this->resolveCartCount($request),
            'notifications' => fn () => $this->resolveNotifications($user),
        ];
    }

    /**
     * Jumlah jenis item aktif pada session keranjang Customer.
     */
    private function resolveCartCount(Request $request): int
    {
        if (! $request->hasSession()) {
            return 0;
        }

        $rawCart = $request->session()->get('cart', []);
        if (! is_array($rawCart) || empty($rawCart)) {
            return 0;
        }

        $count = 0;
        foreach ($rawCart as $entry) {
            $qty = is_array($entry)
                ? (float) ($entry['quantity_kg'] ?? $entry['qty'] ?? 0)
                : (float) $entry;
            if ($qty > 0) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Ringkasan notifikasi pesanan terbaru sesuai peran pengguna.
     */
    private function resolveNotifications($user): array
    {
        if (! $user) {
            return ['count' => 0, 'items' => []];
        }

        if ($user->role === 'admin') {
            $paidOrders = Order::with('customer:user_id,name')
                ->where('status', 'lunas')
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (Order $order) => [
                    'order_id' => $order->order_id,
                    'order_code' => $order->order_code,
                    'title' => "Pembayaran Lunas {$order->order_code}",
                    'subtitle' => ($order->customer?->name ?? 'Customer') . ' • Rp' . number_format((float) $order->total_amount, 0, ',', '.'),
                    'status' => $order->status,
                ])
                ->values()
                ->all();

            return [
                'count' => Order::where('status', 'lunas')->count(),
                'items' => $paidOrders,
            ];
        }

        if ($user->role === 'customer') {
            $recentUpdates = Order::where('customer_id', $user->user_id)
                ->whereIn('status', ['lunas', 'dikirim'])
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (Order $order) => [
                    'order_id' => $order->order_id,
                    'order_code' => $order->order_code,
                    'title' => $order->status === 'dikirim'
                        ? "Pesanan {$order->order_code} sedang dikirim"
                        : "Pembayaran {$order->order_code} telah lunas",
                    'subtitle' => 'Rp' . number_format((float) $order->total_amount, 0, ',', '.'),
                    'status' => $order->status,
                ])
                ->values()
                ->all();

            return [
                'count' => count($recentUpdates),
                'items' => $recentUpdates,
            ];
        }

        return ['count' => 0, 'items' => []];
    }
}
