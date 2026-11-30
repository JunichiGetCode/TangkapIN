<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class CustomerCheckoutController extends Controller
{
    private const DEFAULT_SHIPPING_FEE = 45000.00;

    /**
     * US-30 (TAN-69): Halaman Checkout & Ringkasan Belanja Customer.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Jika customer membuka invoice/pesanan tertentu via ?order={order_id}
        $activeOrder = null;
        if ($request->filled('order')) {
            $foundOrder = Order::with(['items.product.catchRecord.species', 'payment'])
                ->where('order_id', (string) $request->query('order'))
                ->where('customer_id', $user->user_id)
                ->first();

            if ($foundOrder) {
                $activeOrder = $this->formatOrder($foundOrder);
            }
        }

        // Bangun daftar item keranjang (dari session keranjang atau produk aktif etalase)
        $cartItems = $this->resolveCheckoutItems($request, $activeOrder);

        $subtotalProduk = (float) collect($cartItems)->sum('subtotal');
        $totalBeratKg = (float) collect($cartItems)->sum('quantity_kg');
        $shippingFee = count($cartItems) > 0 ? self::DEFAULT_SHIPPING_FEE : 0.0;
        $grandTotal = $subtotalProduk + $shippingFee;

        $serverKey = (string) config('services.midtrans.server_key', '');
        $clientKey = (string) config('services.midtrans.client_key', '');
        $isProduction = (bool) config('services.midtrans.is_production', false);

        // Gunakan Snap JS resmi bila pasangan ClientKey & ServerKey Midtrans asli sudah diisi
        $hasLiveMidtransKeys = $clientKey !== ''
            && $serverKey !== ''
            && $serverKey !== 'SB-Mid-server-tangkapin-sandbox';

        return Inertia::render('Customer/Checkout', [
            'cartItems' => $cartItems,
            'summary' => [
                'subtotal_produk' => $subtotalProduk,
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
            'customerDefaults' => [
                'recipient_name' => $user->name ?? '',
                'phone' => '',
                'address' => '',
                'notes' => '',
            ],
            'midtrans' => [
                'client_key' => $clientKey,
                'is_production' => $isProduction,
                'has_live_keys' => $hasLiveMidtransKeys,
                'snap_js_url' => $isProduction
                    ? 'https://app.midtrans.com/snap/snap.js'
                    : 'https://app.sandbox.midtrans.com/snap/snap.js',
            ],
        ]);
    }

    /**
     * AC #1, #2, #3: Validasi alamat & stok real-time, buat pesanan 'menunggu_pembayaran',
     * alokasikan stok, dan terbitkan Snap Token Midtrans Sandbox.
     */
    public function process(Request $request): JsonResponse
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
            $result = DB::transaction(function () use ($user, $validated) {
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

                $shippingFee = self::DEFAULT_SHIPPING_FEE;
                $grandTotal = round($subtotalProduk + $shippingFee, 2);

                // Format gabungan alamat pengiriman lengkap + penerima + catatan ke kolom shipping_address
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

                // Potong/alokasikan stok produk dan simpan rincian item pesanan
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

                // Request Snap Token ke Midtrans Sandbox (atau token simulator jika memakai key lokal)
                [$snapToken, $snapMode] = $this->createMidtransSnapToken($order, $user, $preparedItems, $shippingFee);
                $order->update(['snap_token' => $snapToken]);

                return [
                    'error' => false,
                    'order' => $order->fresh(['items.product.catchRecord.species', 'payment']),
                    'snap_token' => $snapToken,
                    'snap_mode' => $snapMode,
                ];
            });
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
            'message' => 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran melalui Midtrans.',
            'order' => $this->formatOrder($result['order']),
            'snap_token' => $result['snap_token'],
            'snap_mode' => $result['snap_mode'],
        ], 201);
    }

    /**
     * AC #4 & #5: Callback hasil simulasi Snap Midtrans (sukses -> lunas; gagal/batal/expire -> kembalikan stok).
     */
    public function handleSnapResult(Request $request, string $orderId): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'result_status' => ['required', 'string', 'in:settlement,capture,pending,failed,cancel,expire'],
            'payment_type' => ['nullable', 'string', 'max:50'],
        ]);

        $order = Order::with(['items.product.catchRecord.species', 'payment'])
            ->where('order_id', $orderId)
            ->where('customer_id', $user->user_id)
            ->firstOrFail();

        $resultStatus = $validated['result_status'];
        $paymentType = $validated['payment_type'] ?? 'midtrans_sandbox';

        DB::transaction(function () use ($order, $resultStatus, $paymentType, $request) {
            $lockedOrder = Order::where('order_id', $order->order_id)->lockForUpdate()->first();

            Payment::updateOrCreate(
                ['order_id' => $lockedOrder->order_id],
                [
                    'payment_type' => $paymentType,
                    'status' => $resultStatus,
                    'payload' => $request->all(),
                ]
            );

            // AC #4: Pembayaran sukses -> status pesanan menjadi 'lunas' & bersihkan session keranjang
            if (in_array($resultStatus, ['settlement', 'capture'], true)) {
                if ($lockedOrder->status === 'menunggu_pembayaran') {
                    $lockedOrder->update(['status' => 'lunas']);
                }
                $request->session()->forget('cart');
            }

            // AC #5: Pembayaran gagal, dibatalkan, atau kedaluwarsa -> kembalikan alokasi stok & status 'batal'
            if (in_array($resultStatus, ['failed', 'cancel', 'expire'], true)) {
                if ($lockedOrder->status === 'menunggu_pembayaran') {
                    foreach ($lockedOrder->items as $item) {
                        Product::where('product_id', $item->product_id)
                            ->lockForUpdate()
                            ->increment('stock_kg', (float) $item->quantity_kg);
                    }
                    $lockedOrder->update(['status' => 'batal']);
                }
            }
        });

        $freshOrder = $order->fresh(['items.product.catchRecord.species', 'payment']);

        return response()->json([
            'message' => match ($freshOrder->status) {
                'lunas' => 'Pembayaran berhasil terverifikasi! Pesanan Anda telah lunas.',
                'batal' => 'Transaksi Gagal / Dibatalkan. Alokasi stok produk telah dikembalikan, silakan coba bayar ulang.',
                default => 'Pesanan masih menunggu penyelesaian pembayaran.',
            },
            'order' => $this->formatOrder($freshOrder),
        ]);
    }

    /**
     * AC #5: Mencoba bayar ulang untuk pesanan yang gagal/batal atau masih menunggu pembayaran.
     */
    public function retryPayment(Request $request, string $orderId): JsonResponse
    {
        $user = $request->user();

        $order = Order::with(['items.product.catchRecord.species', 'payment'])
            ->where('order_id', $orderId)
            ->where('customer_id', $user->user_id)
            ->firstOrFail();

        if ($order->status === 'lunas' || $order->status === 'dikirim') {
            return response()->json([
                'message' => 'Pesanan ini sudah lunas.',
                'order' => $this->formatOrder($order),
            ], 422);
        }

        $result = DB::transaction(function () use ($order, $user) {
            $lockedOrder = Order::with('items')->where('order_id', $order->order_id)->lockForUpdate()->first();

            // Jika sebelumnya status 'batal' (stok sudah sempat dikembalikan), validasi & alokasikan ulang stok!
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

            [$snapToken, $snapMode] = $this->createMidtransSnapToken(
                $lockedOrder,
                $user,
                $preparedItems,
                self::DEFAULT_SHIPPING_FEE
            );
            $lockedOrder->update(['snap_token' => $snapToken]);

            return [
                'error' => false,
                'order' => $lockedOrder->fresh(['items.product.catchRecord.species', 'payment']),
                'snap_token' => $snapToken,
                'snap_mode' => $snapMode,
            ];
        });

        if ($result['error']) {
            return response()->json([
                'code' => 'INSUFFICIENT_STOCK',
                'message' => implode(' ', $result['messages']),
                'details' => $result['messages'],
            ], 422);
        }

        return response()->json([
            'message' => 'Sesi pembayaran ulang berhasil disiapkan.',
            'order' => $this->formatOrder($result['order']),
            'snap_token' => $result['snap_token'],
            'snap_mode' => $result['snap_mode'],
        ]);
    }

    /**
     * Ambil item checkout dari session('cart'), activeOrder, atau fallback produk aktif etalase.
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

        // Fallback otomatis dari produk etalase aktif apabila keranjang session belum terisi
        if (empty($items)) {
            $publishedProducts = Product::with('catchRecord.species')
                ->where('is_published', true)
                ->where('stock_kg', '>', 0)
                ->limit(3)
                ->get();

            $defaultQuantities = [2.0, 1.0, 3.0];
            foreach ($publishedProducts as $idx => $product) {
                $desiredQty = $defaultQuantities[$idx] ?? 1.0;
                $safeQty = min($desiredQty, (float) $product->stock_kg);
                if ($safeQty > 0) {
                    $items[] = $this->formatProductCartItem($product, $safeQty);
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

    private function createMidtransSnapToken(Order $order, $user, array $preparedItems, float $shippingFee): array
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        $clientKey = (string) config('services.midtrans.client_key', '');
        $isProduction = (bool) config('services.midtrans.is_production', false);

        $hasLiveMidtransKeys = $clientKey !== ''
            && $serverKey !== ''
            && $serverKey !== 'SB-Mid-server-tangkapin-sandbox';

        if ($hasLiveMidtransKeys) {
            $endpoint = $isProduction
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

            $itemDetails = [];
            foreach ($preparedItems as $idx => $item) {
                $itemDetails[] = [
                    'id' => 'ITEM-' . ($idx + 1),
                    'price' => (int) round($item['subtotal']),
                    'quantity' => 1,
                    'name' => mb_substr($item['species_name'] . ' (' . $item['quantity_kg'] . ' Kg)', 0, 50),
                ];
            }

            if ($shippingFee > 0) {
                $itemDetails[] = [
                    'id' => 'SHIPPING',
                    'price' => (int) round($shippingFee),
                    'quantity' => 1,
                    'name' => 'Biaya Pengiriman Cold-Chain',
                ];
            }

            try {
                $response = Http::withOptions($this->resolveHttpSslOptions())
                    ->withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->timeout(10)
                    ->post($endpoint, [
                        'transaction_details' => [
                            'order_id' => $order->order_id,
                            'gross_amount' => (int) round((float) $order->total_amount),
                        ],
                        'customer_details' => [
                            'first_name' => $user->name,
                            'email' => $user->email,
                        ],
                        'item_details' => $itemDetails,
                        'enabled_payments' => [
                            'bca_va', 'bni_va', 'bri_va', 'permata_va', 'other_va',
                            'gopay', 'shopeepay', 'qris',
                        ],
                    ]);

                if ($response->successful() && $response->json('token')) {
                    return [(string) $response->json('token'), 'midtrans_live'];
                }
            } catch (\Throwable) {
                // Fallback ke built-in Midtrans Sandbox Snap Window jika jaringan lokal terputus
            }
        }

        return ['snap-sandbox-' . substr(str_replace('-', '', $order->order_id), 0, 16), 'sandbox_simulator'];
    }

    /**
     * Mengatasi bug bawaan Laragon 8.0 Windows di mana curl.cainfo mengarah ke path installer yang tidak ada.
     */
    private function resolveHttpSslOptions(): array
    {
        $configuredCa = (string) ini_get('curl.cainfo');
        if ($configuredCa !== '' && file_exists($configuredCa)) {
            return [];
        }

        $laragonCa = 'C:/laragon/etc/ssl/cacert.pem';
        if (file_exists($laragonCa)) {
            return ['verify' => $laragonCa];
        }

        return app()->environment('local', 'testing') ? ['verify' => false] : [];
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
            'payment_type' => $order->payment?->payment_type
                ? strtoupper(str_replace('_', ' ', $order->payment->payment_type))
                : 'Midtrans Sandbox',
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
