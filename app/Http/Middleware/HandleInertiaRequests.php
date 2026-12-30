<?php

namespace App\Http\Middleware;

use App\Models\NelayanPayout;
use App\Models\Order;
use Carbon\Carbon;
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
     * Ringkasan notifikasi pesanan & pencairan dana terbaru sesuai peran pengguna.
     */
    private function resolveNotifications($user): array
    {
        if (! $user) {
            return ['count' => 0, 'items' => []];
        }

        if ($user->role === 'admin') {
            $paidOrdersCount = Order::where('status', 'lunas')->count();
            $pendingPayoutsCount = NelayanPayout::where('status', 'menunggu')->count();

            $paidOrders = Order::with('customer:user_id,name')
                ->where('status', 'lunas')
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (Order $order) => [
                    'type' => 'order',
                    'id' => $order->order_id,
                    'order_id' => $order->order_id,
                    'order_code' => $order->order_code,
                    'title' => "Pembayaran Lunas {$order->order_code}",
                    'subtitle' => ($order->customer?->name ?? 'Customer') . ' • Rp' . number_format((float) $order->total_amount, 0, ',', '.'),
                    'status' => $order->status,
                    'timestamp' => $order->updated_at?->timestamp ?? 0,
                ]);

            $pendingPayouts = NelayanPayout::with('nelayan:user_id,name')
                ->where('status', 'menunggu')
                ->orderByDesc('requested_at')
                ->limit(5)
                ->get()
                ->map(fn (NelayanPayout $payout) => [
                    'type' => 'payout',
                    'id' => $payout->payout_id,
                    'payout_id' => $payout->payout_id,
                    'reference_code' => $payout->display_code,
                    'title' => "Pengajuan Pencairan {$payout->display_code}",
                    'subtitle' => ($payout->nelayan?->name ?? 'Nelayan') . ' • Rp ' . number_format((float) $payout->amount, 0, ',', '.'),
                    'status' => $payout->status,
                    'timestamp' => $payout->requested_at?->timestamp ?? 0,
                ]);

            $items = $paidOrders
                ->concat($pendingPayouts)
                ->sortByDesc('timestamp')
                ->take(6)
                ->values()
                ->all();

            return [
                'count' => $paidOrdersCount + $pendingPayoutsCount,
                'paidOrdersCount' => $paidOrdersCount,
                'pendingPayoutsCount' => $pendingPayoutsCount,
                'items' => $items,
            ];
        }

        if ($user->role === 'nelayan') {
            $recentPayouts = NelayanPayout::with('processor:user_id,name')
                ->where('nelayan_id', $user->user_id)
                ->orderByRaw('COALESCE(processed_at, requested_at) DESC')
                ->limit(5)
                ->get()
                ->map(function (NelayanPayout $payout) {
                    $amountFormatted = 'Rp ' . number_format((float) $payout->amount, 0, ',', '.');
                    $processedAt = $payout->processed_at
                        ? Carbon::parse($payout->processed_at)->locale('id')->translatedFormat('d M Y, H:i')
                        : null;
                    $requestedAt = $payout->requested_at
                        ? Carbon::parse($payout->requested_at)->locale('id')->translatedFormat('d M Y, H:i')
                        : '-';

                    if ($payout->status === 'disetujui') {
                        $title = "Pencairan {$payout->display_code} Disetujui";
                        $subtitle = "{$amountFormatted} • Diproses " . ($payout->processor?->name ?? 'Admin') . ($processedAt ? " pada {$processedAt}" : '');
                    } elseif ($payout->status === 'ditolak') {
                        $title = "Pencairan {$payout->display_code} Ditolak";
                        $subtitle = "Saldo {$amountFormatted} dikembalikan" . ($processedAt ? " • {$processedAt}" : '');
                    } else {
                        $title = "Pengajuan {$payout->display_code} Menunggu Konfirmasi";
                        $subtitle = "{$amountFormatted} • Diajukan {$requestedAt}";
                    }

                    return [
                        'type' => 'payout',
                        'id' => $payout->payout_id,
                        'payout_id' => $payout->payout_id,
                        'reference_code' => $payout->display_code,
                        'title' => $title,
                        'subtitle' => $subtitle,
                        'status' => $payout->status,
                        'status_label' => $payout->status_label,
                        'processed_at_formatted' => $processedAt,
                        'processor_name' => $payout->processor?->name,
                        'rejection_reason' => $payout->rejection_reason,
                    ];
                })
                ->values()
                ->all();

            $processedCount = collect($recentPayouts)
                ->whereIn('status', ['disetujui', 'ditolak'])
                ->count();

            return [
                'count' => $processedCount > 0 ? $processedCount : count($recentPayouts),
                'processedCount' => $processedCount,
                'items' => $recentPayouts,
            ];
        }

        if ($user->role === 'customer') {
            $recentUpdates = Order::where('customer_id', $user->user_id)
                ->whereIn('status', ['lunas', 'dikirim'])
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (Order $order) => [
                    'type' => 'order',
                    'id' => $order->order_id,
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
