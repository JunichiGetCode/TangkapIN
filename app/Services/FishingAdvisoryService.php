<?php

namespace App\Services;

use App\Models\FishSpecies;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Collection;

class FishingAdvisoryService
{
    public function marketSummary(int $year, int $month): Collection
    {
        // Penjualan dari pesanan lunas pada periode terpilih.
        $sales = OrderItem::query()
            ->whereHas('order', function ($query) use ($year, $month) {
                $query->where('status', 'lunas')
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $month);
            })
            ->with('product.catchRecord')
            ->get();

        $soldBySpecies = $sales
            ->filter(fn ($item) => $item->product?->catchRecord?->species_id)
            ->groupBy(fn ($item) => $item->product->catchRecord->species_id)
            ->map(fn ($items) => (float) $items->sum('quantity_kg'));

        // Produk aktif di etalase TangkapIN.
        $products = Product::query()
            ->published()
            ->with('catchRecord')
            ->get()
            ->filter(fn ($product) => $product->catchRecord?->species_id);

        $productsBySpecies = $products->groupBy(
            fn ($product) => $product->catchRecord->species_id
        );

        return FishSpecies::query()
            ->get()
            ->map(function ($species) use ($soldBySpecies, $productsBySpecies) {
                $speciesProducts = $productsBySpecies->get(
                    $species->species_id,
                    collect()
                );

                $soldKg = (float) (
                    $soldBySpecies->get($species->species_id) ?? 0
                );

                $stockKg = (float) $speciesProducts->sum('stock_kg');

                // Rata-rata harga produk aktif untuk spesies ini.
                $estimatedPrice = $speciesProducts->isNotEmpty()
                    ? round(
                        (float) $speciesProducts->avg('price_per_kg'),
                        2
                    )
                    : null;

                return [
                    'species_id' => $species->species_id,
                    'species_name' => $species->name,
                    'sold_kg' => $soldKg,
                    'stock_kg' => $stockKg,
                    'estimated_price_per_kg' => $estimatedPrice,
                    'priority_status' => $this->classifyMarket(
                        $soldKg,
                        $stockKg
                    ),
                ];
            });
    }

    public function classifyMarket(
        float $soldKg,
        float $stockKg
    ): ?string {
        // Belum ada data penjualan yang cukup.
        if ($soldKg <= 0) {
            return null;
        }

        // Aturan sementara: penjualan tinggi, stok rendah.
        if ($soldKg >= 5 && $stockKg <= $soldKg / 2) {
            return 'rekomendasi_tinggi';
        }

        // Aturan sementara: stok menumpuk.
        if ($stockKg >= $soldKg * 3) {
            return 'dibatasi';
        }

        return 'netral';
    }
}
