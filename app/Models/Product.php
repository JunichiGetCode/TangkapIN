<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'products';
    protected $primaryKey = 'product_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'catch_id',
        'price_per_kg',
        'stock_kg',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'stock_kg' => 'decimal:2',
            'is_published' => 'boolean',
        ];
    }

    /**
     * US-09: hanya produk yang tayang di etalase.
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function catchRecord(): BelongsTo
    {
        return $this->belongsTo(CatchRecord::class, 'catch_id', 'catch_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id', 'product_id');
    }

    /**
     * Memetakan nama spesies ke salah satu dari 4 kategori utama etalase Customer.
     *
     * @return array{key: string, label: string}
     */
    public static function resolveSpeciesCategory(string $speciesName): array
    {
        $normalized = strtolower(trim($speciesName));

        if (str_contains($normalized, 'udang') || str_contains($normalized, 'lobster')) {
            return ['key' => 'udang-lobster', 'label' => 'Udang & Lobster'];
        }

        if (
            str_contains($normalized, 'cumi') ||
            str_contains($normalized, 'kerang') ||
            str_contains($normalized, 'sotong') ||
            str_contains($normalized, 'gurita') ||
            str_contains($normalized, 'tiram')
        ) {
            return ['key' => 'kerang-cumi', 'label' => 'Kerang & Cumi'];
        }

        if (str_contains($normalized, 'kepiting') || str_contains($normalized, 'rajungan')) {
            return ['key' => 'kepiting-rajungan', 'label' => 'Kepiting & Rajungan'];
        }

        return ['key' => 'ikan', 'label' => 'Ikan'];
    }

    /**
     * Mengembalikan path URL gambar lokal untuk setiap spesies hasil laut.
     */
    public static function resolveSpeciesImageUrl(string $speciesName): string
    {
        $normalized = strtolower(trim($speciesName));

        $keywordImages = [
            'tuna' => '/images/seafood/tuna-sirip-kuning.jpg',
            'tongkol' => '/images/seafood/ikan-tongkol.jpg',
            'cakalang' => '/images/seafood/ikan-cakalang.jpg',
            'kakap' => '/images/seafood/kakap-merah.jpg',
            'kembung' => '/images/seafood/ikan-kembung.jpg',
            'kerapu' => '/images/seafood/kerapu-macan.jpg',
            'udang' => '/images/seafood/udang-windu.jpg',
            'lobster' => '/images/seafood/lobster-pasir.jpg',
            'rajungan' => '/images/seafood/rajungan.jpg',
            'kepiting' => '/images/seafood/rajungan.jpg',
            'cumi' => '/images/seafood/cumi-segar.jpg',
            'kerang' => '/images/seafood/cumi-segar.jpg',
        ];

        foreach ($keywordImages as $keyword => $path) {
            if (str_contains($normalized, $keyword)) {
                return $path;
            }
        }

        return '/images/seafood/hero-seafood.jpg';
    }

    /**
     * Format data produk terpadu untuk Katalog dan Beranda Customer.
     *
     * @return array<string, mixed>
     */
    public function toCatalogItem(float $cartQtyKg = 0.0): array
    {
        $species = $this->catchRecord?->species;
        $speciesName = $species?->name ?? 'Hasil Laut Segar';
        $category = self::resolveSpeciesCategory($speciesName);
        $captureDate = $this->catchRecord?->capture_date;
        $freshness = self::resolveFreshnessStatus($captureDate);
        $rawDescription = trim((string) ($species?->description ?? ''));
        $nelayanName = ($this->catchRecord && $this->catchRecord->relationLoaded('user'))
            ? ($this->catchRecord->user?->name ?? 'Nelayan Mitra TangkapIN')
            : 'Nelayan Mitra TangkapIN';

        return [
            'product_id' => $this->product_id,
            'species_name' => $speciesName,
            'category_key' => $category['key'],
            'category_label' => $category['label'],
            'image_url' => $species ? $species->resolveImageUrl() : self::resolveSpeciesImageUrl($speciesName),
            'description' => $rawDescription !== '' ? $rawDescription : null,
            'freshness_label' => $freshness['label'],
            'freshness_status' => $freshness['detail'],
            'nelayan_name' => $nelayanName,
            'catch_weight_kg' => $this->catchRecord ? (float) $this->catchRecord->weight_kg : null,
            'price_per_kg' => (float) $this->price_per_kg,
            'stock_kg' => (float) $this->stock_kg,
            'capture_date' => $captureDate?->format('Y-m-d'),
            'capture_date_formatted' => $captureDate?->translatedFormat('d M Y') ?? '-',
            'current_cart_qty_kg' => $cartQtyKg,
        ];
    }

    /**
     * Menentukan label dan keterangan kesegaran berdasarkan tanggal tangkapan.
     *
     * @return array{label: string, detail: string}
     */
    public static function resolveFreshnessStatus(?\Carbon\CarbonInterface $captureDate): array
    {
        if (! $captureDate) {
            return [
                'label' => 'Kualitas Cold-Chain',
                'detail' => 'Hasil laut segar yang disimpan dengan rantai dingin standar TangkapIN.',
            ];
        }

        $daysOld = (int) $captureDate->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);

        if ($daysOld <= 0) {
            return [
                'label' => 'Sangat Segar (Hari Ini)',
                'detail' => 'Baru ditangkap hari ini dan langsung disimpan dalam rantai dingin standar TangkapIN.',
            ];
        }

        if ($daysOld === 1) {
            return [
                'label' => 'Segar (Tangkapan Kemarin)',
                'detail' => 'Hasil tangkapan 1 hari lalu dengan suhu rantai dingin terjaga optimal.',
            ];
        }

        if ($daysOld <= 3) {
            return [
                'label' => 'Segar Terjaga',
                'detail' => "Ditangkap {$daysOld} hari lalu, kesegaran dijaga melalui penyimpanan cold-chain TangkapIN.",
            ];
        }

        return [
            'label' => 'Cold-Chain Terjaga',
            'detail' => 'Disimpan dalam penyimpanan rantai dingin standar TangkapIN untuk menjaga kualitas hasil laut.',
        ];
    }
}
