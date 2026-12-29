<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\MidtransException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerCheckoutController extends Controller
{
    public const SHIPPING_FEE_PER_KG = 5000.00;

    public static function calculateShippingFee(float $totalWeightKg): float
    {
        if ($totalWeightKg <= 0) {
            return 0.0;
        }

        return round($totalWeightKg * self::SHIPPING_FEE_PER_KG, 2);
    }

    /**
     * US-30 (TAN-69): Halaman Checkout & Ringkasan Belanja Customer.
     */
    public function index(Request $request, MidtransService $midtrans): Response
    {
        $user = $request->user();

        // Mendukung ?order={uuid} maupun redirect finish resmi Midtrans ?order_id={midtrans_order_id}
        $requestedOrderId = (string) ($request->query('order') ?: $request->query('order_id') ?: '');
        $baseRequestedId = (string) preg_replace('/-R\d+$/', '', $requestedOrderId);

        $activeOrder = null;
        $shippingDefaults = [
            'recipient_name' => $user->name ?? '',
            'phone' => '',
            'address' => '',
            'notes' => '',
        ];

        if ($baseRequestedId !== '') {
            $foundOrder = Order::with(['items.product.catchRecord.species', 'payment'])
                ->where('customer_id', $user->user_id)
                ->where(function ($q) use ($requestedOrderId, $baseRequestedId) {
                    $q->where('order_id', $baseRequestedId)
                      ->orWhere('order_id', $requestedOrderId);
                })
                ->first();

            if ($foundOrder) {
                if ($foundOrder->status === 'menunggu_pembayaran' && $foundOrder->snap_token && $midtrans->hasConfiguredKeys()) {
                    try {
                        $foundOrder = $midtrans->syncOrderStatus($foundOrder, 'auto_poll');
                        if ($foundOrder->status === 'lunas') {
                            $request->session()->forget('cart');
                        }
                    } catch (\Throwable) {
                        // Biarkan status terakhir tetap tampil jika jaringan sementara lambat
                    }
                }

                $activeOrder = $this->formatOrder($foundOrder);
                $parsedShipping = Order::parseShippingDetails(
                    (string) $foundOrder->shipping_address,
                    $user->name ?? ''
                );
                $shippingDefaults = [
                    'recipient_name' => $parsedShipping['recipient_name'] ?? ($user->name ?? ''),
                    'phone' => ($parsedShipping['recipient_phone'] ?? '-') !== '-' ? $parsedShipping['recipient_phone'] : '',
                    'address' => ($parsedShipping['address'] ?? '-') !== '-' ? $parsedShipping['address'] : '',
                    'notes' => $parsedShipping['notes'] ?? '',
                ];
            }
        }

        // Bangun daftar item keranjang dari session keranjang atau pesanan aktif
        $cartItems = $this->resolveCheckoutItems($request, $activeOrder);

        $subtotalProduk = (float) collect($cartItems)->sum('subtotal');
        $totalBeratKg = round((float) collect($cartItems)->sum('quantity_kg'), 2);
        $shippingFee = $activeOrder
            ? (float) $activeOrder['shipping_fee']
            : self::calculateShippingFee($totalBeratKg);
        $grandTotal = round($subtotalProduk + $shippingFee, 2);

        return Inertia::render('Customer/Checkout', [
            'cartItems' => $cartItems,
            'summary' => [
                'subtotal_produk' => $subtotalProduk,
                'shipping_rate_per_kg' => self::SHIPPING_FEE_PER_KG,
                'shipping_fee' => $shippingFee,
                'total_weight_kg' => $totalBeratKg,
                'grand_total' => $grandTotal,
                'item_count' => count($cartItems),
            ],
            'activeOrder' => $activeOrder,
            'invoicePreview' => [
                'invoice_number' => $activeOrder['invoice_number'] ?? $this->generatePreviewInvoiceNumber(),
                'date_formatted' => $activeOrder['date_formatted'] ?? Carbon::now()->translatedFormat('d F Y'),
                'status' => $activeOrder['status'] ?? 'menunggu_pembayaran',
            ],
            'customerDefaults' => $shippingDefaults,
            'midtrans' => [
                'client_key' => $midtrans->clientKey(),
                'is_production' => $midtrans->isProduction(),
                'has_live_keys' => $midtrans->hasConfiguredKeys(),
                'snap_js_url' => $midtrans->snapJsUrl(),
                'simulator_url' => $midtrans->simulatorUrl(),
            ],
        ]);
    }

    /**
     * AC #1, #2, #3: Validasi alamat & stok real-time, buat pesanan 'menunggu_pembayaran',
     * alokasikan stok, dan terbitkan Snap Token resmi dari Midtrans Sandbox API.
     */
    public function process(Request $request, MidtransService $midtrans): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:300'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'string'],
            'items.*.quantity_kg' => ['required', 'numeric', 'gt:0'],
        ], [
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'phone.required' => 'Nomor telepon penerima wajib diisi.',
            'address.required' => 'Alamat pengiriman lengkap wajib diisi.',
            'items.required' => 'Keranjang belanja masih kosong.',
        ]);

        try {
            $result = DB::transaction(function () use ($user, $validated, $midtrans) {
                $requestedItems = collect($validated['items']);
                $productIds = $requestedItems->pluck('product_id')->unique()->values();

                // Lock baris produk untuk mencegah race-condition stok (AC #2)
                $products = Product::with('catchRecord.species')
                    ->whereIn('product_id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                $insufficientMessages = [];
                $preparedItems = [];
                $subtotalProduk = 0.0;

                foreach ($requestedItems as $reqItem) {
                    $product = $products->get($reqItem['product_id']);
                    $qty = round((float) $reqItem['quantity_kg'], 2);

                    if (! $product || ! $product->is_published) {
                        $insufficientMessages[] = 'Salah satu produk sudah tidak tersedia di etalase.';
                        continue;
                    }

                    $speciesName = $product->catchRecord?->species?->name ?? 'Produk Ikan';
                    $availableStock = (float) $product->stock_kg;

                    if ($availableStock < $qty) {
                        $sisaFormatted = rtrim(rtrim(number_format($availableStock, 2, ',', '.'), '0'), ',');
                        $insufficientMessages[] = "Stok {$speciesName} tidak mencukupi (tersisa {$sisaFormatted} Kg, diminta {$qty} Kg).";
                        continue;
                    }

                    $lineSubtotal = round((float) $product->price_per_kg * $qty, 2);
                    $subtotalProduk += $lineSubtotal;

                    $preparedItems[] = [
                        'product' => $product,
                        'species_name' => $speciesName,
                        'quantity_kg' => $qty,
                        'price_per_kg' => (float) $product->price_per_kg,
                        'subtotal' => $lineSubtotal,
                    ];
                }

                // AC #2: Batalkan pembuatan pesanan jika stok tidak mencukupi
                if (! empty($insufficientMessages)) {
                    return [
                        'error' => true,
                        'messages' => $insufficientMessages,
                    ];
                }

                $totalWeightKg = round((float) collect($preparedItems)->sum('quantity_kg'), 2);
                $shippingFee = self::calculateShippingFee($totalWeightKg);
                $grandTotal = round($subtotalProduk + $shippingFee, 2);

                $formattedAddress = sprintf(
                    "%s (%s) — %s%s",
                    trim($validated['recipient_name']),
                    trim($validated['phone']),
                    trim($validated['address']),
                    ! empty($validated['notes']) ? ' | Catatan: ' . trim($validated['notes']) : ''
                );

                // AC #3: Buat pesanan berstatus 'menunggu_pembayaran'
                $order = Order::create([
                    'customer_id' => $user->user_id,
                    'total_amount' => $grandTotal,
                    'shipping_address' => $formattedAddress,
                    'status' => 'menunggu_pembayaran',
                ]);

                foreach ($preparedItems as $pi) {
                    /** @var Product $prod */
                    $prod = $pi['product'];
                    $prod->decrement('stock_kg', $pi['quantity_kg']);

                    OrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $prod->product_id,
                        'quantity_kg' => $pi['quantity_kg'],
                        'subtotal' => $pi['subtotal'],
                    ]);
                }

                // Terbitkan Snap Token resmi dari Midtrans Sandbox API
                $snap = $midtrans->createSnapTransaction(
                    $order,
                    $user,
                    $preparedItems,
                    $shippingFee,
                    $validated,
                    false
                );

                $order->update([
                    'snap_token' => $snap['token'],
                    'total_amount' => $snap['gross_amount'],
                ]);

                Payment::updateOrCreate(
                    ['order_id' => $order->order_id],
                    [
                        'payment_type' => 'midtrans',
                        'status' => 'pending',
                        'payload' => [
                            'midtrans_order_id' => $snap['midtrans_order_id'],
                            'snap_token' => $snap['token'],
                            'redirect_url' => $snap['redirect_url'],
                        ],
                    ]
                );

                return [
                    'error' => false,
                    'order' => $order->fresh(['items.product.catchRecord.species', 'payment']),
                    'snap_token' => $snap['token'],
                    'snap_redirect_url' => $snap['redirect_url'],
                    'midtrans_order_id' => $snap['midtrans_order_id'],
                ];
            });
        } catch (MidtransException $e) {
            return response()->json([
                'code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 'SERVER_ERROR',
                'message' => 'Terjadi kesalahan saat memproses checkout: ' . $e->getMessage(),
            ], 500);
        }

        if ($result['error']) {
            return response()->json([
                'code' => 'INSUFFICIENT_STOCK',
                'message' => implode(' ', $result['messages']),
                'details' => $result['messages'],
            ], 422);
        }

        return response()->json([
            'message' => 'Transaksi Midtrans Sandbox berhasil dibuat. Silakan pilih metode pembayaran pada jendela Midtrans.',
            'order' => $this->formatOrder($result['order']),
            'snap_token' => $result['snap_token'],
            'snap_redirect_url' => $result['snap_redirect_url'],
            'midtrans_order_id' => $result['midtrans_order_id'],
        ], 201);
    }

    /**
     * AC #4 & #5: Verifikasi status pembayaran langsung ke Midtrans Core API v2 setelah interaksi Snap.
     */
    public function handleSnapResult(Request $request, string $orderId, MidtransService $midtrans): JsonResponse
    {
        return $this->performMidtransSync($request, $orderId, $midtrans);
    }

    /**
     * Polling / tombol "Cek Status Pembayaran" untuk mengecek pelunasan dari Midtrans Simulator.
     */
    public function syncStatus(Request $request, string $orderId, MidtransService $midtrans): JsonResponse
    {
        return $this->performMidtransSync($request, $orderId, $midtrans);
    }

    /**
     * Membatalkan pesanan pending secara eksplisit & mengembalikan alokasi stok produk (AC #5).
     */
    public function cancelOrder(Request $request, string $orderId, MidtransService $midtrans): JsonResponse
    {
        $request->merge(['client_context' => 'force_cancel']);

        return $this->performMidtransSync($request, $orderId, $midtrans);
    }

    private function performMidtransSync(Request $request, string $orderId, MidtransService $midtrans): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'client_context' => ['nullable', 'string', 'in:on_success,on_pending,on_error,on_close,manual_check,auto_poll,force_cancel'],
            'result_status' => ['nullable', 'string', 'in:settlement,capture,pending,failed,cancel,expire'],
            'payment_type' => ['nullable', 'string', 'max:50'],
        ]);

        $order = Order::with(['items.product.catchRecord.species', 'payment'])
            ->where('order_id', $orderId)
            ->where('customer_id', $user->user_id)
            ->firstOrFail();

        $clientContext = $validated['client_context'] ?? match ($validated['result_status'] ?? '') {
            'settlement', 'capture' => 'on_success',
            'pending' => 'on_pending',
            'failed', 'expire' => 'on_error',
            'cancel' => 'on_close',
            default => 'manual_check',
        };

        try {
            $freshOrder = $midtrans->syncOrderStatus($order, $clientContext);
        } catch (MidtransException $e) {
            return response()->json([
                'code' => $e->errorCode,
                'message' => $e->getMessage(),
                'order' => $this->formatOrder($order),
            ], $e->httpStatus);
        }

        if ($freshOrder->status === 'lunas') {
            $request->session()->forget('cart');
        }

        return response()->json([
            'message' => match ($freshOrder->status) {
                'lunas' => 'Pembayaran di Midtrans Sandbox berhasil terverifikasi! Pesanan Anda telah lunas.',
                'batal' => 'Transaksi dibatalkan / kedaluwarsa di Midtrans. Alokasi stok produk telah dikembalikan, silakan coba bayar ulang.',
                default => 'Menunggu penyelesaian pembayaran melalui Midtrans Sandbox.',
            },
            'order' => $this->formatOrder($freshOrder),
        ]);
    }

    /**
     * AC #5: Mencoba bayar ulang untuk pesanan yang gagal/batal atau melanjutkan sesi pembayaran.
     */
    public function retryPayment(Request $request, string $orderId, MidtransService $midtrans): JsonResponse
    {
        $user = $request->user();

        $order = Order::with(['items.product.catchRecord.species', 'payment'])
            ->where('order_id', $orderId)
            ->where('customer_id', $user->user_id)
            ->firstOrFail();

        if (in_array($order->status, ['lunas', 'dikirim'], true)) {
            return response()->json([
                'message' => 'Pesanan ini sudah lunas.',
                'order' => $this->formatOrder($order),
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($order, $user, $midtrans) {
                $lockedOrder = Order::with(['items', 'payment'])->where('order_id', $order->order_id)->lockForUpdate()->first();

                if ($lockedOrder->status === 'batal') {
                    $insufficient = [];
                    foreach ($lockedOrder->items as $item) {
                        $prod = Product::with('catchRecord.species')
                            ->where('product_id', $item->product_id)
                            ->lockForUpdate()
                            ->first();

                        $speciesName = $prod?->catchRecord?->species?->name ?? 'Produk Ikan';
                        if (! $prod || ! $prod->is_published || (float) $prod->stock_kg < (float) $item->quantity_kg) {
                            $sisa = $prod ? (float) $prod->stock_kg : 0;
                            $insufficient[] = "Stok {$speciesName} tidak mencukupi untuk bayar ulang (tersisa {$sisa} Kg).";
                        }
                    }

                    if (! empty($insufficient)) {
                        return [
                            'error' => true,
                            'messages' => $insufficient,
                        ];
                    }

                    foreach ($lockedOrder->items as $item) {
                        Product::where('product_id', $item->product_id)
                            ->decrement('stock_kg', (float) $item->quantity_kg);
                    }

                    $lockedOrder->update(['status' => 'menunggu_pembayaran']);
                } else {
                    // Batalkan transaksi pending lama di Midtrans sebelum menerbitkan sesi baru
                    $oldMidtransId = (string) ($lockedOrder->payment?->payload['midtrans_order_id'] ?? '');
                    if ($oldMidtransId !== '') {
                        $midtrans->cancelRemoteTransaction($oldMidtransId);
                    }
                }

                $preparedItems = $lockedOrder->items->map(function ($item) {
                    $prod = Product::with('catchRecord.species')->find($item->product_id);
                    $qty = (float) $item->quantity_kg;
                    $sub = (float) $item->subtotal;

                    return [
                        'product' => $prod,
                        'species_name' => $prod?->catchRecord?->species?->name ?? 'Hasil Laut Segar',
                        'quantity_kg' => $qty,
                        'price_per_kg' => $qty > 0 ? round($sub / $qty, 2) : 0.0,
                        'subtotal' => $sub,
                    ];
                })->all();

                $totalWeightKg = round((float) collect($preparedItems)->sum('quantity_kg'), 2);
                $shippingFee = self::calculateShippingFee($totalWeightKg);

                $parsedShipping = Order::parseShippingDetails((string) $lockedOrder->shipping_address, $user->name ?? '');

                $snap = $midtrans->createSnapTransaction(
                    $lockedOrder,
                    $user,
                    $preparedItems,
                    $shippingFee,
                    [
                        'recipient_name' => $parsedShipping['recipient_name'] ?? $user->name,
                        'phone' => ($parsedShipping['recipient_phone'] ?? '-') !== '-' ? $parsedShipping['recipient_phone'] : '',
                        'address' => $parsedShipping['address'] ?? $lockedOrder->shipping_address,
                    ],
                    true
                );

                $lockedOrder->update([
                    'snap_token' => $snap['token'],
                    'total_amount' => $snap['gross_amount'],
                ]);

                Payment::updateOrCreate(
                    ['order_id' => $lockedOrder->order_id],
                    [
                        'payment_type' => 'midtrans',
                        'status' => 'pending',
                        'payload' => [
                            'midtrans_order_id' => $snap['midtrans_order_id'],
                            'snap_token' => $snap['token'],
                            'redirect_url' => $snap['redirect_url'],
                        ],
                    ]
                );

                return [
                    'error' => false,
                    'order' => $lockedOrder->fresh(['items.product.catchRecord.species', 'payment']),
                    'snap_token' => $snap['token'],
                    'snap_redirect_url' => $snap['redirect_url'],
                ];
            });
        } catch (MidtransException $e) {
            return response()->json([
                'code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }

        if ($result['error']) {
            return response()->json([
                'code' => 'INSUFFICIENT_STOCK',
                'message' => implode(' ', $result['messages']),
                'details' => $result['messages'],
            ], 422);
        }

        return response()->json([
            'message' => 'Sesi pembayaran ulang Midtrans Sandbox berhasil disiapkan.',
            'order' => $this->formatOrder($result['order']),
            'snap_token' => $result['snap_token'],
            'snap_redirect_url' => $result['snap_redirect_url'],
        ]);
    }

    /**
     * Ambil item checkout dari session('cart') atau pesanan aktif.
     */
    private function resolveCheckoutItems(Request $request, ?array $activeOrder): array
    {
        if ($activeOrder && ! empty($activeOrder['items'])) {
            return $activeOrder['items'];
        }

        $sessionCart = $request->session()->get('cart', []);
        $items = [];

        if (is_array($sessionCart) && ! empty($sessionCart)) {
            foreach ($sessionCart as $key => $entry) {
                $productId = is_array($entry) ? ($entry['product_id'] ?? $key) : $key;
                $qty = is_array($entry) ? (float) ($entry['quantity_kg'] ?? $entry['qty'] ?? 1) : (float) $entry;

                if ($qty <= 0) {
                    continue;
                }

                $product = Product::with('catchRecord.species')->where('product_id', $productId)->first();
                if ($product && $product->is_published) {
                    $items[] = $this->formatProductCartItem($product, $qty);
                }
            }
        }

        return $items;
    }

    private function formatProductCartItem(Product $product, float $qty): array
    {
        $speciesName = $product->catchRecord?->species?->name ?? 'Hasil Laut Segar';
        $price = (float) $product->price_per_kg;

        return [
            'product_id' => $product->product_id,
            'species_name' => $speciesName,
            'initials' => $this->makeInitials($speciesName),
            'quantity_kg' => $qty,
            'available_stock_kg' => (float) $product->stock_kg,
            'price_per_kg' => $price,
            'subtotal' => round($price * $qty, 2),
        ];
    }

    private function formatOrder(Order $order): array
    {
        $items = $order->items->map(function ($item) {
            $product = $item->product;
            $speciesName = $product?->catchRecord?->species?->name ?? 'Hasil Laut Segar';
            $qty = (float) $item->quantity_kg;
            $subtotal = (float) $item->subtotal;
            $pricePerKg = $product ? (float) $product->price_per_kg : ($qty > 0 ? round($subtotal / $qty, 2) : 0.0);

            return [
                'product_id' => $item->product_id,
                'species_name' => $speciesName,
                'initials' => $this->makeInitials($speciesName),
                'quantity_kg' => $qty,
                'available_stock_kg' => $product ? (float) $product->stock_kg : 0.0,
                'price_per_kg' => $pricePerKg,
                'subtotal' => $subtotal,
            ];
        })->values()->all();

        $subtotalProduk = (float) collect($items)->sum('subtotal');
        $totalAmount = (float) $order->total_amount;
        $shippingFee = max(0.0, round($totalAmount - $subtotalProduk, 2));
        $createdAt = $order->created_at ? Carbon::parse($order->created_at) : Carbon::now();

        $cleanSuffix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $order->order_id), -4));
        $payload = is_array($order->payment?->payload) ? $order->payment->payload : [];

        return [
            'order_id' => $order->order_id,
            'invoice_number' => sprintf('INV/GTK/%s/%s', $createdAt->format('Y'), str_pad($cleanSuffix, 4, '0', STR_PAD_LEFT)),
            'date_formatted' => $createdAt->translatedFormat('d F Y'),
            'status' => $order->status,
            'subtotal_produk' => $subtotalProduk,
            'shipping_fee' => $shippingFee,
            'total_weight_kg' => (float) collect($items)->sum('quantity_kg'),
            'total_amount' => $totalAmount,
            'shipping_address' => $order->shipping_address,
            'snap_token' => $order->snap_token,
            'snap_redirect_url' => (string) ($payload['redirect_url'] ?? ''),
            'midtrans_order_id' => (string) ($payload['midtrans_order_id'] ?? $order->order_id),
            'payment_status' => $order->payment?->status,
            'payment_type' => Order::formatPaymentMethodLabel($order->payment?->payment_type),
            'payment_instruction' => MidtransService::extractPaymentInstruction($order->payment),
            'items' => $items,
        ];
    }

    private function generatePreviewInvoiceNumber(): string
    {
        return sprintf('INV/GTK/%s/%04d', Carbon::now()->format('Y'), Order::count() + 893);
    }

    private function makeInitials(string $text): string
    {
        $words = collect(preg_split('/\s+/', trim($text)))
            ->filter(fn ($w) => strtolower($w) !== 'ikan');

        if ($words->isEmpty()) {
            return 'IK';
        }

        $initials = $words->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');

        return strlen($initials) === 1
            ? mb_strtoupper(mb_substr($words->first(), 0, 2))
            : $initials;
    }
}
