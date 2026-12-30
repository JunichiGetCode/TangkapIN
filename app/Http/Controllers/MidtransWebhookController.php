<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    /**
     * US-30 (TAN-69): Endpoint Webhook Midtrans Sandbox
     * untuk konfirmasi otomatis pembayaran dan pengembalian stok.
     */
    public function handle(Request $request): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) ($request->input('fraud_status') ?? 'accept');
        $paymentType = $request->input('payment_type');

        $serverKey = (string) config('services.midtrans.server_key', '');

        if (
            $orderId === '' ||
            $statusCode === '' ||
            $grossAmount === '' ||
            $signatureKey === '' ||
            $serverKey === ''
        ) {
            return response()->json([
                'message' => 'Payload atau konfigurasi signature Midtrans tidak lengkap.',
            ], 403);
        }

        $expectedSignature = hash(
            'sha512',
            $orderId . $statusCode . $grossAmount . $serverKey
        );

        if (! hash_equals($expectedSignature, $signatureKey)) {
            return response()->json([
                'message' => 'Signature key tidak valid.',
            ], 403);
        }

        $baseOrderId = (string) preg_replace('/-R\d+$/', '', $orderId);

        $order = Order::with('items')
            ->where(function ($q) use ($orderId, $baseOrderId) {
                $q->where('order_id', $orderId);
                if ($baseOrderId !== $orderId) {
                    $q->orWhere('order_id', $baseOrderId);
                }
            })
            ->first();

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        DB::transaction(function () use (
            $order,
            $transactionStatus,
            $fraudStatus,
            $paymentType,
            $request,
            $isPaid
        ) {
            $lockedOrder = Order::with('items')
                ->where('order_id', $order->order_id)
                ->lockForUpdate()
                ->first();

            $payment = Payment::where('order_id', $lockedOrder->order_id)
                ->lockForUpdate()
                ->first();

            // Pertahankan tanggal pembayaran yang sudah tercatat.
            $paidAt = $payment?->paid_at;

            if ($isPaid && ! $paidAt) {
                // Prioritaskan waktu pelunasan dari Midtrans.
                // Gunakan transaction_time jika settlement_time tidak tersedia.
                $paymentTimestamp = $request->input('settlement_time')
                    ?: $request->input('transaction_time');

                try {
                    $paidAt = $paymentTimestamp
                        ? Carbon::parse($paymentTimestamp)
                        : now();
                } catch (\Throwable) {
                    $paidAt = now();
                }
            }

            $paymentAttributes = [
                'payment_type' => $paymentType
                    ? (string) $paymentType
                    : 'midtrans',
                'status' => $transactionStatus !== ''
                    ? $transactionStatus
                    : 'unknown',
                'payload' => $request->all(),
                'paid_at' => $paidAt,
            ];

            if ($payment) {
                $payment->update($paymentAttributes);
            } else {
                Payment::create(array_merge(
                    ['order_id' => $lockedOrder->order_id],
                    $paymentAttributes
                ));
            }

            if (
                $isPaid &&
                $lockedOrder->status === 'menunggu_pembayaran'
            ) {
                $lockedOrder->update([
                    'status' => 'lunas',
                ]);
            } elseif (
                in_array(
                    $transactionStatus,
                    ['cancel', 'deny', 'expire'],
                    true
                ) &&
                $lockedOrder->status === 'menunggu_pembayaran'
            ) {
                foreach ($lockedOrder->items as $item) {
                    Product::where('product_id', $item->product_id)
                        ->lockForUpdate()
                        ->increment('stock_kg', (float) $item->quantity_kg);
                }

                $lockedOrder->update([
                    'status' => 'batal',
                ]);
            }
        });

        return response()->json([
            'message' => 'Webhook berhasil diproses.',
            'order_id' => $order->order_id,
            'status' => $order->fresh()->status,
        ]);
    }
}
