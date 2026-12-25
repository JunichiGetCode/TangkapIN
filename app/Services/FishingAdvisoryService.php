<?php

namespace App\Services;

use App\Models\FishSpecies;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FishingAdvisoryService
{
    public function marketSummary(int $year, int $month): Collection
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->addMonth();
        $previousStart = $start->copy()->subMonth();

        // Hanya menghitung pesanan yang sudah lunas (termasuk yang sudah dikirim).
        $sales = OrderItem::query()
            ->whereHas('order', function ($query) use ($previousStart, $end) {
                $query->whereIn('status', ['lunas', 'dikirim'])
                    ->where('created_at', '>=', $previousStart)
                    ->where('created_at', '<', $end);
            })
            ->with(['order', 'product.catchRecord'])
            ->get();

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
            ->map(function ($species) use (
                $sales,
                $productsBySpecies,
                $start,
                $end,
                $previousStart
            ) {
                $speciesSales = $sales->filter(
                    fn ($item) =>
                        $item->product?->catchRecord?->species_id
                        === $species->species_id
                );

                $currentSales = $speciesSales->filter(
                    fn ($item) =>
                        $item->order?->created_at >= $start
                        && $item->order?->created_at < $end
                );

                $previousSales = $speciesSales->filter(
                    fn ($item) =>
                        $item->order?->created_at >= $previousStart
                        && $item->order?->created_at < $start
                );

                $soldKg = (float) $currentSales->sum('quantity_kg');
                $previousSoldKg = (float) $previousSales->sum('quantity_kg');

                $speciesProducts = $productsBySpecies->get(
                    $species->species_id,
                    collect()
                );

                $stockKg = (float) $speciesProducts->sum('stock_kg');

                // Harga rata-rata produk aktif di TangkapIN.
                $estimatedPrice = $speciesProducts->isNotEmpty()
                    ? round(
                        (float) $speciesProducts->avg('price_per_kg'),
                        2
                    )
                    : null;

                // Tren hanya dihitung jika kedua bulan punya penjualan.
                $demandTrend = null;

                if ($soldKg > 0 && $previousSoldKg > 0) {
                    $ratio = $soldKg / $previousSoldKg;

                    if ($ratio > 1.15) {
                        $demandTrend = 'naik';
                    } elseif ($ratio < 0.85) {
                        $demandTrend = 'turun';
                    } else {
                        $demandTrend = 'stabil';
                    }
                }

                // Perkiraan waktu dari produk dibuat hingga pesanan dibuat.
                // Bukan waktu pembayaran berhasil atau waktu stok habis.
                $absorptionDays = $currentSales
                    ->filter(
                        fn ($item) =>
                            $item->product?->created_at
                            && $item->order?->created_at
                    )
                    ->map(function ($item) {
                        $productDate = Carbon::parse(
                            $item->product->created_at
                        );

                        $orderDate = Carbon::parse(
                            $item->order->created_at
                        );

                        return max(
                            0,
                            $productDate->diffInDays($orderDate)
                        );
                    });

                $averageAbsorption = $absorptionDays->isNotEmpty()
                    ? round((float) $absorptionDays->avg(), 2)
                    : null;

                return [
                    'species_id' => $species->species_id,
                    'species_name' => $species->name,
                    'sold_kg' => $soldKg,
                    'previous_sold_kg' => $previousSoldKg,
                    'stock_kg' => $stockKg,
                    'estimated_price_per_kg' => $estimatedPrice,
                    'demand_trend' => $demandTrend,
                    'avg_absorption_days' => $averageAbsorption,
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
        // Belum ada bukti penjualan pada bulan terpilih.
        if ($soldKg <= 0) {
            return null;
        }

        // Aturan prototipe, belum tervalidasi secara bisnis.
        if ($soldKg >= 5 && $stockKg <= $soldKg / 2) {
            return 'rekomendasi_tinggi';
        }

        if ($stockKg >= $soldKg * 3) {
            return 'dibatasi';
        }

        return 'netral';
    }
}
