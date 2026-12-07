<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_LABELS = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'lunas' => 'Lunas',
        'dikirim' => 'Dikirim',
        'batal' => 'Dibatalkan',
    ];

    protected $table = 'orders';
    protected $primaryKey = 'order_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'customer_id',
        'total_amount',
        'shipping_address',
        'status',
        'snap_token',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id', 'order_id');
    }

    /**
     * Format kode order ringkas yang konsisten di Admin dan Customer.
     */
    public function getOrderCodeAttribute(): string
    {
        $clean = strtoupper(str_replace('-', '', (string) $this->order_id));

        return '#TKP-' . str_pad(substr($clean, -4), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Label status pesanan dalam bahasa Indonesia.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Konversi pesanan menjadi payload terstruktur untuk halaman Admin & Customer.
     */
    public function toOrderSummary(): array
    {
        $customerName = $this->customer?->name ?? 'Customer Tidak Diketahui';
        $items = $this->relationLoaded('items')
            ? $this->items->map(function (OrderItem $item) {
                $speciesName = $item->product?->catchRecord?->species?->name ?? 'Produk Hasil Laut';
                $qty = (float) $item->quantity_kg;
                $subtotal = (float) $item->subtotal;
                $pricePerKg = $item->product?->price_per_kg !== null
                    ? (float) $item->product->price_per_kg
                    : ($qty > 0 ? round($subtotal / $qty, 2) : 0.0);

                return [
                    'order_item_id' => $item->order_item_id,
                    'product_id' => $item->product_id,
                    'species_name' => $speciesName,
                    'initials' => self::makeInitials($speciesName),
                    'quantity_kg' => $qty,
                    'quantity_formatted' => rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',') . ' Kg',
                    'price_per_kg' => $pricePerKg,
                    'price_per_kg_formatted' => 'Rp' . number_format($pricePerKg, 0, ',', '.'),
                    'subtotal' => $subtotal,
                    'subtotal_formatted' => 'Rp' . number_format($subtotal, 0, ',', '.'),
                ];
            })->values()->all()
            : [];

        $createdAt = $this->created_at
            ? Carbon::parse($this->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H.i') . ' WIB'
            : '-';

        $createdAtShort = $this->created_at
            ? Carbon::parse($this->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i')
            : '-';

        $subtotalProduk = (float) collect($items)->sum('subtotal');
        $totalAmount = (float) $this->total_amount;
        $shippingFee = $totalAmount > $subtotalProduk ? round($totalAmount - $subtotalProduk, 2) : 0.0;

        $paymentStatus = $this->relationLoaded('payment') ? $this->payment?->status : null;
        $paymentLabel = match (true) {
            in_array($this->status, ['lunas', 'dikirim'], true) && $paymentStatus === 'capture' => 'Midtrans Capture',
            in_array($this->status, ['lunas', 'dikirim'], true) => 'Midtrans Settlement',
            $this->status === 'batal' => 'Transaksi Dibatalkan',
            default => 'Menunggu Midtrans',
        };

        return [
            'order_id' => $this->order_id,
            'order_code' => $this->order_code,
            'customer_id' => $this->customer_id,
            'customer_name' => $customerName,
            'customer_email' => $this->customer?->email ?? '-',
            'customer_initials' => self::makeInitials($customerName),
            'subtotal_produk' => $subtotalProduk,
            'subtotal_produk_formatted' => 'Rp' . number_format($subtotalProduk, 0, ',', '.'),
            'shipping_fee' => $shippingFee,
            'shipping_fee_formatted' => 'Rp' . number_format($shippingFee, 0, ',', '.'),
            'total_amount' => $totalAmount,
            'total_formatted' => 'Rp' . number_format($totalAmount, 0, ',', '.'),
            'shipping_address' => $this->shipping_address,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'payment_label' => $paymentLabel,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_at_formatted' => $createdAt,
            'created_at_short' => $createdAtShort,
            'items' => $items,
            'payment' => $this->relationLoaded('payment') && $this->payment ? [
                'payment_id' => $this->payment->payment_id,
                'payment_type' => $this->payment->payment_type,
                'status' => $this->payment->status,
                'updated_at_formatted' => $this->payment->updated_at
                    ? Carbon::parse($this->payment->updated_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H.i') . ' WIB'
                    : '-',
            ] : null,
        ];
    }

    /**
     * Menghasilkan inisial 2 huruf dari nama customer atau spesies ikan.
     */
    public static function makeInitials(string $label): string
    {
        $parts = preg_split('/\s+/', trim($label)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr($parts[0] ?? 'TK', 0, 2));
    }
}
