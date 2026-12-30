<?php

namespace App\Services;

use App\Exceptions\MidtransException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    public function clientKey(): string
    {
        return trim((string) config('services.midtrans.client_key', ''));
    }

    public function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key', ''));
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function hasConfiguredKeys(): bool
    {
        $clientKey = $this->clientKey();
        $serverKey = $this->serverKey();

        return $clientKey !== ''
            && $serverKey !== ''
            && $serverKey !== 'SB-Mid-server-tangkapin-sandbox';
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public function snapTransactionUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function coreApiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public function simulatorUrl(): string
    {
        return 'https://simulator.sandbox.midtrans.com';
    }

    /**
     * Membuat transaksi resmi pada Midtrans Snap API (Sandbox / Production).
     *
     * @return array{token: string, redirect_url: string, midtrans_order_id: string, gross_amount: int}
     */
    public function createSnapTransaction(
        Order $order,
        User $user,
        array $preparedItems,
        float $shippingFee,
        array $shippingInfo = [],
        bool $isRetry = false
    ): array {
        if (! $this->hasConfiguredKeys()) {
            throw new MidtransException(
                'MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY belum dikonfigurasi pada file .env. Silakan isi Access Keys dari Midtrans Sandbox Dashboard.',
                'MIDTRANS_KEYS_MISSING',
                422
            );
        }

        $itemDetails = [];
        foreach ($preparedItems as $idx => $item) {
            $itemDetails[] = [
                'id' => 'ITEM-' . ($idx + 1),
                'price' => (int) round((float) $item['subtotal']),
                'quantity' => 1,
                'name' => mb_substr($item['species_name'] . ' (' . $item['quantity_kg'] . ' Kg)', 0, 50),
            ];
        }

        if ($shippingFee > 0) {
            $totalWeightKg = round((float) array_sum(array_column($preparedItems, 'quantity_kg')), 2);
            $weightLabel = rtrim(rtrim(number_format($totalWeightKg, 2, ',', '.'), '0'), ',');
            $itemDetails[] = [
                'id' => 'SHIPPING',
                'price' => (int) round($shippingFee),
                'quantity' => 1,
                'name' => mb_substr("Ongkir ({$weightLabel} Kg x Rp5.000)", 0, 50),
            ];
        }

        $grossAmount = (int) array_sum(array_column($itemDetails, 'price'));
        $midtransOrderId = $isRetry
            ? $order->order_id . '-R' . now()->timestamp
            : $order->order_id;

        $recipientName = trim((string) ($shippingInfo['recipient_name'] ?? $user->name ?? 'Customer'));
        $recipientPhone = trim((string) ($shippingInfo['phone'] ?? ''));
        $recipientAddress = trim((string) ($shippingInfo['address'] ?? $order->shipping_address ?? ''));

        $payload = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $recipientName,
                'email' => $user->email,
                'phone' => $recipientPhone,
                'shipping_address' => [
                    'first_name' => $recipientName,
                    'phone' => $recipientPhone,
                    'address' => mb_substr($recipientAddress, 0, 200),
                    'country_code' => 'IDN',
                ],
            ],
            'item_details' => $itemDetails,
            'callbacks' => [
                'finish' => url('/checkout?order=' . $order->order_id),
            ],
        ];

        try {
            $response = Http::withOptions($this->resolveHttpSslOptions())
                ->withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->post($this->snapTransactionUrl(), $payload);
        } catch (\Throwable $e) {
            throw new MidtransException(
                'Gagal terhubung ke server Midtrans Sandbox: ' . $e->getMessage(),
                'MIDTRANS_NETWORK_ERROR',
                502
            );
        }

        if ($response->status() === 401) {
            throw new MidtransException(
                'Autentikasi ke Midtrans Sandbox ditolak (401 Unauthorized). Periksa kembali MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY pada file .env — salin langsung menggunakan tombol Copy di Midtrans Sandbox Dashboard (Settings -> Access Keys).',
                'MIDTRANS_UNAUTHORIZED',
                422
            );
        }

        if (! $response->successful() || ! $response->json('token')) {
            $errors = $response->json('error_messages');
            $detail = is_array($errors)
                ? implode(' ', $errors)
                : ($response->json('message') ?? $response->body());

            throw new MidtransException(
                'Midtrans Sandbox menolak pembuatan transaksi: ' . $detail,
                'MIDTRANS_API_ERROR',
                422
            );
        }

        return [
            'token' => (string) $response->json('token'),
            'redirect_url' => (string) ($response->json('redirect_url') ?? ''),
            'midtrans_order_id' => $midtransOrderId,
            'gross_amount' => $grossAmount,
        ];
    }

    /**
     * Mengecek status transaksi real-time langsung ke Midtrans Core API v2.
     */
    public function fetchTransactionStatus(string $midtransOrderId): array
    {
        if (! $this->hasConfiguredKeys()) {
            throw new MidtransException(
                'Konfigurasi Midtrans Sandbox belum lengkap di .env.',
                'MIDTRANS_KEYS_MISSING',
                422
            );
        }

        $url = $this->coreApiBaseUrl() . '/' . urlencode($midtransOrderId) . '/status';

        try {
            $response = Http::withOptions($this->resolveHttpSslOptions())
                ->withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(12)
                ->get($url);
        } catch (\Throwable $e) {
            throw new MidtransException(
                'Tidak dapat memeriksa status transaksi ke Midtrans Sandbox: ' . $e->getMessage(),
                'MIDTRANS_NETWORK_ERROR',
                502
            );
        }

        if ($response->status() === 401) {
            throw new MidtransException(
                'MIDTRANS_SERVER_KEY tidak valid (401 Unauthorized saat mengecek status transaksi).',
                'MIDTRANS_UNAUTHORIZED',
                422
            );
        }

        $data = $response->json();

        return is_array($data) ? $data : ['status_code' => (string) $response->status()];
    }

    /**
     * Membatalkan transaksi pending di Midtrans Core API v2 (best-effort).
     */
    public function cancelRemoteTransaction(string $midtransOrderId): void
    {
        if (! $this->hasConfiguredKeys() || $midtransOrderId === '') {
            return;
        }

        try {
            Http::withOptions($this->resolveHttpSslOptions())
                ->withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(10)
                ->post($this->coreApiBaseUrl() . '/' . urlencode($midtransOrderId) . '/cancel');
        } catch (\Throwable) {
            // Abaikan bila transaksi belum terbentuk di sisi Midtrans (404/412)
        }
    }

    /**
     * Sinkronisasi status Order & Payment lokal berdasarkan status resmi dari Midtrans Core API v2.
     *
     * @param string|null $clientContext 'on_success' | 'on_pending' | 'on_error' | 'on_close' | 'manual_check' | 'auto_poll' | 'force_cancel'
     */
    public function syncOrderStatus(Order $order, ?string $clientContext = null): Order
    {
        $order->loadMissing(['items', 'payment']);
        $existingPayload = is_array($order->payment?->payload) ? $order->payment->payload : [];
        $midtransOrderId = (string) ($existingPayload['midtrans_order_id'] ?? $order->order_id);

        if ($clientContext === 'force_cancel') {
            $this->cancelRemoteTransaction($midtransOrderId);
            $this->markOrderCancelledAndRestoreStock($order->order_id, 'cancel', $existingPayload);

            return $order->fresh(['items.product.catchRecord.species', 'payment']);
        }

        $statusData = $this->fetchTransactionStatus($midtransOrderId);
        $statusCode = (string) ($statusData['status_code'] ?? '');
        $transactionStatus = strtolower((string) ($statusData['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($statusData['fraud_status'] ?? 'accept'));
        $paymentType = (string) ($statusData['payment_type'] ?? ($order->payment?->payment_type ?? 'midtrans'));

        // Pertahankan metadata Snap (token, redirect_url, midtrans_order_id) pada payload
        $mergedPayload = array_merge($existingPayload, $statusData, [
            'midtrans_order_id' => $midtransOrderId,
        ]);

        // Kasus 1: Transaksi belum dibuat di Midtrans (404 — user baru membuka Snap lalu menutupnya sebelum pilih metode)
        if ($statusCode === '404' || $transactionStatus === '') {
            if (in_array($clientContext, ['on_close', 'on_error'], true)) {
                $this->markOrderCancelledAndRestoreStock($order->order_id, 'cancel', $mergedPayload);
            }

            return $order->fresh(['items.product.catchRecord.species', 'payment']);
        }

        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        if ($isPaid) {
            DB::transaction(function () use ($order, $paymentType, $transactionStatus, $statusData, $mergedPayload) {
                $lockedOrder = Order::with('items')->where('order_id', $order->order_id)->lockForUpdate()->first();
                $existingPayment = Payment::where('order_id', $lockedOrder->order_id)->lockForUpdate()->first();

                $paidAt = $existingPayment?->paid_at;
                if (! $paidAt) {
                    $rawTime = $statusData['settlement_time'] ?? $statusData['transaction_time'] ?? null;
                    try {
                        $paidAt = $rawTime ? Carbon::parse($rawTime) : now();
                    } catch (\Throwable) {
                        $paidAt = now();
                    }
                }

                Payment::updateOrCreate(
                    ['order_id' => $lockedOrder->order_id],
                    [
                        'payment_type' => $paymentType !== '' ? $paymentType : 'midtrans',
                        'status' => $transactionStatus,
                        'paid_at' => $paidAt,
                        'payload' => $mergedPayload,
                    ]
                );

                // Bila sebelumnya pesanan sempat batal namun pembayaran di Midtrans akhirnya settled, potong kembali stok
                if ($lockedOrder->status === 'batal') {
                    foreach ($lockedOrder->items as $item) {
                        Product::where('product_id', $item->product_id)
                            ->lockForUpdate()
                            ->decrement('stock_kg', (float) $item->quantity_kg);
                    }
                    $lockedOrder->update(['status' => 'lunas']);
                } elseif ($lockedOrder->status === 'menunggu_pembayaran') {
                    $lockedOrder->update(['status' => 'lunas']);
                }
            });

            return $order->fresh(['items.product.catchRecord.species', 'payment']);
        }

        if ($transactionStatus === 'pending') {
            DB::transaction(function () use ($order, $paymentType, $mergedPayload) {
                $lockedOrder = Order::where('order_id', $order->order_id)->lockForUpdate()->first();
                $existingPayment = Payment::where('order_id', $lockedOrder->order_id)->lockForUpdate()->first();

                Payment::updateOrCreate(
                    ['order_id' => $lockedOrder->order_id],
                    [
                        'payment_type' => $paymentType !== '' ? $paymentType : 'midtrans',
                        'status' => 'pending',
                        'paid_at' => $existingPayment?->paid_at,
                        'payload' => $mergedPayload,
                    ]
                );
            });

            return $order->fresh(['items.product.catchRecord.species', 'payment']);
        }

        if (in_array($transactionStatus, ['cancel', 'deny', 'expire', 'failure'], true)) {
            $this->markOrderCancelledAndRestoreStock($order->order_id, $transactionStatus, $mergedPayload, $paymentType);
        }

        return $order->fresh(['items.product.catchRecord.species', 'payment']);
    }

    /**
     * Ekstrak instruksi pembayaran (VA Number / Bill Key / Payment Code) dari payload Midtrans
     * agar memudahkan pengguna menyalin nomor pembayaran ke Simulator Midtrans.
     */
    public static function extractPaymentInstruction(?Payment $payment): ?array
    {
        if (! $payment || ! is_array($payment->payload)) {
            return null;
        }

        $p = $payment->payload;
        $type = strtolower((string) ($p['payment_type'] ?? $payment->payment_type ?? ''));

        if (! empty($p['va_numbers']) && is_array($p['va_numbers'])) {
            $firstVa = $p['va_numbers'][0] ?? null;
            if (is_array($firstVa) && ! empty($firstVa['va_number'])) {
                $bank = strtoupper((string) ($firstVa['bank'] ?? 'BANK'));

                return [
                    'channel' => "{$bank} Virtual Account",
                    'label' => 'Nomor Virtual Account',
                    'code' => (string) $firstVa['va_number'],
                ];
            }
        }

        if (! empty($p['permata_va_number'])) {
            return [
                'channel' => 'Permata Virtual Account',
                'label' => 'Nomor Virtual Account',
                'code' => (string) $p['permata_va_number'],
            ];
        }

        if ($type === 'echannel' && ! empty($p['bill_key'])) {
            $biller = (string) ($p['biller_code'] ?? '70012');

            return [
                'channel' => 'Mandiri Bill Payment',
                'label' => 'Kode Perusahaan / Kode Bayar',
                'code' => "{$biller} / {$p['bill_key']}",
            ];
        }

        if ($type === 'cstore' && ! empty($p['payment_code'])) {
            $store = ucfirst((string) ($p['store'] ?? 'Gerai Retail'));

            return [
                'channel' => $store,
                'label' => 'Kode Pembayaran',
                'code' => (string) $p['payment_code'],
            ];
        }

        if ($type !== '' && $type !== 'midtrans') {
            return [
                'channel' => strtoupper(str_replace('_', ' ', $type)),
                'label' => 'Metode Pembayaran',
                'code' => null,
            ];
        }

        return null;
    }

    private function markOrderCancelledAndRestoreStock(
        string $orderId,
        string $paymentStatus,
        array $payload,
        string $paymentType = 'midtrans'
    ): void {
        DB::transaction(function () use ($orderId, $paymentStatus, $payload, $paymentType) {
            $lockedOrder = Order::with('items')->where('order_id', $orderId)->lockForUpdate()->first();
            if (! $lockedOrder) {
                return;
            }

            $existingPayment = Payment::where('order_id', $lockedOrder->order_id)->lockForUpdate()->first();

            Payment::updateOrCreate(
                ['order_id' => $lockedOrder->order_id],
                [
                    'payment_type' => $paymentType !== '' ? $paymentType : ($existingPayment?->payment_type ?? 'midtrans'),
                    'status' => $paymentStatus,
                    'paid_at' => $existingPayment?->paid_at,
                    'payload' => $payload,
                ]
            );

            if ($lockedOrder->status === 'menunggu_pembayaran') {
                foreach ($lockedOrder->items as $item) {
                    Product::where('product_id', $item->product_id)
                        ->lockForUpdate()
                        ->increment('stock_kg', (float) $item->quantity_kg);
                }
                $lockedOrder->update(['status' => 'batal']);
            }
        });
    }

    /**
     * Mengatasi bug bawaan Laragon 8.0 Windows di mana curl.cainfo mengarah ke path installer yang tidak ada.
     */
    public function resolveHttpSslOptions(): array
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
}
