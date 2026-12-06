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
            ->map(fn ($items) => $items->sum('quantity_kg'));

        $products = Product::query()
            ->published()
            ->with('catchRecord')
            ->get();

        $stockBySpecies = $products
            ->filter(fn ($product) => $product->catchRecord?->species_id)
            ->groupBy(fn ($product) => $product->catchRecord->species_id)
            ->map(fn ($items) => $items->sum('stock_kg'));

        return FishSpecies::query()
            ->get()
            ->map(function ($species) use ($soldBySpecies, $stockBySpecies) {
                $soldKg = (float) ($soldBySpecies->get($species->species_id) ?? 0);
                $stockKg = (float) ($stockBySpecies->get($species->species_id) ?? 0);

                return [
                    'species_id' => $species->species_id,
                    'species_name' => $species->name,
                    'sold_kg' => $soldKg,
                    'stock_kg' => $stockKg,
                    'priority_status' => $this->classifyMarket($soldKg, $stockKg),
                ];
            });
    }

    public function classifyMarket(float $soldKg, float $stockKg): ?string
    {
        if ($soldKg <= 0) {
            return null;
        }

        if ($soldKg >= 5 && $stockKg <= $soldKg / 2) {
            return 'rekomendasi_tinggi';
        }

        if ($stockKg >= $soldKg * 3) {
            return 'dibatasi';
        }

        return 'netral';
    }
}
