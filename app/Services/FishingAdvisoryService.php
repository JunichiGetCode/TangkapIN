<?php

namespace App\Services;

use App\Models\FishingAdvisory;
use App\Models\FishSpecies;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FishingAdvisoryService
{
    public function marketSummary(int $year, int $month, ?Collection $stockBySpecies = null): Collection
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->addMonth();
        $previousStart = $start->copy()->subMonth();
        $now = Carbon::now();
        $previousEnd = $start;

        if ($now >= $start && $now < $end) {
            // Bandingkan bulan berjalan dengan bagian yang setara dari bulan sebelumnya.
            $end = $now;
            $previousEnd = min($start, $previousStart->copy()->add($start->diff($end)));
        }

        $salesBySpecies = OrderItem::query()
            ->where('quantity_kg', '>', 0)
            ->whereHas('order', function ($query) use ($previousStart, $end) {
                $query->whereIn('status', ['lunas', 'dikirim'])
                    ->where('created_at', '>=', $previousStart)
                    ->where('created_at', '<', $end);
            })
            ->with(['order', 'product.catchRecord'])
            ->get()
            ->filter(fn ($item) => $item->product?->catchRecord?->species_id !== null)
            ->groupBy(fn ($item) => $item->product->catchRecord->species_id);

        $stockBySpecies ??= $this->stockSummary();

        return FishSpecies::query()->get()->map(function ($species) use (
            $salesBySpecies, $stockBySpecies, $start, $previousEnd
        ) {
            $sales = $salesBySpecies->get($species->species_id, collect());
            $currentSales = $sales->filter(fn ($item) => $item->order->created_at >= $start);
            $previousSales = $sales->filter(fn ($item) => $item->order->created_at < $previousEnd);
            $soldKg = (float) $currentSales->sum('quantity_kg');
            $previousSoldKg = (float) $previousSales->sum('quantity_kg');
            $stock = $stockBySpecies->get($species->species_id, []);
            $stockKg = $stock['stock_kg'] ?? ($soldKg > 0 ? 0.0 : null);

            $demandTrend = null;
            if ($soldKg > 0 && $previousSoldKg > 0) {
                $ratio = $soldKg / $previousSoldKg;
                $demandTrend = match (true) {
                    $ratio > 1.15 => 'naik',
                    $ratio < 0.85 => 'turun',
                    default => 'stabil',
                };
            }

            // Selang dari pencatatan produk hingga pesanan yang sudah dibayar dibuat.
            $absorptionDays = $currentSales
                ->filter(fn ($item) => $item->product->created_at
                    && $item->product->created_at <= $item->order->created_at)
                ->avg(fn ($item) => $item->product->created_at->diffInDays($item->order->created_at));

            return [
                'species_id' => $species->species_id,
                'species_name' => $species->name,
                'sold_kg' => $soldKg,
                'previous_sold_kg' => $previousSoldKg,
                'stock_kg' => $stockKg,
                'oldest_stock_age_days' => $stock['oldest_stock_age_days'] ?? null,
                'estimated_price_per_kg' => $stock['estimated_price_per_kg'] ?? null,
                'demand_trend' => $demandTrend,
                'avg_absorption_days' => $absorptionDays === null ? null : round($absorptionDays, 2),
                'priority_status' => $this->classifyMarket($soldKg, $stockKg, $demandTrend),
            ];
        });
    }

    public function classifyMarket(float $soldKg, ?float $stockKg, ?string $demandTrend = null): ?string
    {
        return $this->classifyStock(
            $stockKg,
            $soldKg > 0,
            $stockKg !== null
                && $soldKg >= config('fishing_advisory.minimum_demand_kg')
                && $stockKg <= $soldKg / 2
                && $demandTrend !== 'turun'
        );
    }

    public function recommendationCards(int $year, int $month, ?string $zone, Collection $advisories): Collection
    {
        $stockBySpecies = $this->stockSummary();
        $marketBySpecies = $zone === null
            ? $this->marketSummary($year, $month, $stockBySpecies)->keyBy('species_id')
            : collect();
        $advisoriesBySpecies = $advisories->groupBy('species_id');
        $visibleAdvisories = $zone === null ? $advisories : $advisories->whereStrict('fishing_zone', $zone);

        $cards = $visibleAdvisories->map(function (FishingAdvisory $advisory) use ($advisoriesBySpecies, $stockBySpecies, $marketBySpecies) {
            $speciesId = $advisory->species_id;
            $speciesAdvisories = $advisoriesBySpecies->get($speciesId);
            $cardZone = filled($advisory->fishing_zone) ? $advisory->fishing_zone : null;
            $applicableAdvisories = $cardZone === null
                ? $speciesAdvisories
                : $speciesAdvisories->filter(fn ($item) => blank($item->fishing_zone) || $item->fishing_zone === $cardZone);
            $market = $cardZone === null ? $marketBySpecies->get($speciesId, []) : [];

            return $this->makeCard(
                $speciesId,
                $advisory->species->name,
                $market ?: $stockBySpecies->get($speciesId, []),
                $market,
                $applicableAdvisories,
                $advisory
            );
        });

        if ($zone === null) {
            $generalSpeciesIds = $advisories->filter(fn ($item) => blank($item->fishing_zone))->pluck('species_id');
            $automaticCards = $marketBySpecies
                ->filter(fn ($item) => ($item['stock_kg'] !== null || $item['previous_sold_kg'] > 0)
                    && !$generalSpeciesIds->containsStrict($item['species_id']))
                ->map(fn ($item) => $this->makeCard(
                    $item['species_id'],
                    $item['species_name'],
                    $item,
                    $item,
                    $advisoriesBySpecies->get($item['species_id'], collect())
                ));

            $cards = $cards->concat($automaticCards);
        }

        $alternativesByZone = $cards->where('priority_status', 'rekomendasi_tinggi')
            ->sortBy('stock_kg')
            ->groupBy(fn ($card) => $card['fishing_zone'] ?? '');

        return $cards->map(function ($card) use ($alternativesByZone) {
            if ($card['is_overstocked']) {
                $alternatives = $alternativesByZone->get($card['fishing_zone'] ?? '', collect())
                    ->reject(fn ($candidate) => $candidate['species_id'] === $card['species_id'])
                    ->unique('species_id')
                    ->take(3)
                    ->pluck('species.name')
                    ->values()
                    ->all();

                $card['alternatives'] = $alternatives;
            }

            return $card;
        })->values();
    }

    private function stockSummary(): Collection
    {
        $today = Carbon::today();

        return Product::query()->published()
            ->with('catchRecord')
            ->get()
            ->filter(fn ($product) => $product->catchRecord?->species_id !== null)
            ->groupBy(fn ($product) => $product->catchRecord->species_id)
            ->map(function (Collection $products) use ($today) {
                $oldestCaptureDate = $products
                    ->filter(fn ($product) => $product->stock_kg > 0
                        && $product->catchRecord->capture_date
                        && $product->catchRecord->capture_date <= $today)
                    ->min(fn ($product) => $product->catchRecord->capture_date);

                $price = $products->where('price_per_kg', '>', 0)->avg('price_per_kg');

                return [
                    'stock_kg' => (float) $products->sum('stock_kg'),
                    'oldest_stock_age_days' => $oldestCaptureDate === null
                        ? null
                        : (int) $oldestCaptureDate->diffInDays($today),
                    'estimated_price_per_kg' => $price === null ? null : round($price, 2),
                ];
            });
    }

    private function classifyStock(?float $stockKg, bool $hasDemand, bool $supportsPriority): ?string
    {
        if ($stockKg !== null && $stockKg >= config('fishing_advisory.high_stock_kg')) {
            return 'dibatasi';
        }

        if ($stockKg === null || !$hasDemand) {
            return null;
        }

        return $stockKg <= config('fishing_advisory.low_stock_kg') && $supportsPriority
            ? 'rekomendasi_tinggi'
            : 'netral';
    }

    private function makeCard(
        string $speciesId,
        string $speciesName,
        array $stock,
        array $market,
        Collection $advisories,
        ?FishingAdvisory $advisory = null
    ): array {
        $statuses = $advisories->pluck('sustainability_status');
        $risk = $statuses->containsStrict('overfished') ? 'overfished' : null;
        $risk ??= $statuses->containsStrict('waspada') ? 'waspada' : null;
        $sustainability = $risk ?? $advisory?->sustainability_status;

        $recordedTrend = $advisory?->demand_trend;
        $recordedAbsorption = $advisory?->avg_absorption_days;
        // 'stabil' adalah nilai bawaan tabel lama, sehingga perlu bukti tambahan.
        if ($recordedTrend === 'stabil' && $recordedAbsorption === null) {
            $recordedTrend = null;
        }

        $stockKg = $stock['stock_kg'] ?? null;
        $soldKg = $market['sold_kg'] ?? 0.0;
        $trend = $market['demand_trend'] ?? $recordedTrend;
        $hasRecordedDemand = $recordedTrend !== null || $recordedAbsorption !== null;

        $marketPriority = $soldKg > 0
            ? $this->classifyMarket($soldKg, $stockKg, $trend)
            : $this->classifyStock($stockKg, $hasRecordedDemand, $trend !== 'turun');
        $overstocked = $marketPriority === 'dibatasi';
        $priority = $risk === null ? $marketPriority : 'dibatasi';

        $stockReason = match (true) {
            $overstocked => 'Stok ikan ini masih banyak.',
            $marketPriority === 'rekomendasi_tinggi' => 'Stok sedikit dan ikan ini masih diminati.',
            $marketPriority === 'netral' => 'Stok belum menumpuk dan masih ada permintaan.',
            $stockKg === null => 'Data stok ikan ini belum tersedia.',
            default => 'Data permintaan ikan ini belum cukup.',
        };

        return [
            'advisory_id' => $advisory?->advisory_id ?? 'auto-' . $speciesId,
            'species_id' => $speciesId,
            'species' => ['name' => $speciesName],
            'priority_status' => $priority,
            'stock_kg' => $stockKg,
            'oldest_stock_age_days' => $stock['oldest_stock_age_days'] ?? null,
            'estimated_price_per_kg' => $market['estimated_price_per_kg']
                ?? ($advisory?->estimated_price_per_kg > 0 ? $advisory->estimated_price_per_kg : null),
            'avg_absorption_days' => $market['avg_absorption_days'] ?? $recordedAbsorption,
            'demand_trend' => $trend,
            'sustainability_status' => $sustainability,
            'fishing_zone' => filled($advisory?->fishing_zone) ? $advisory->fishing_zone : null,
            'season_name' => $advisory?->season_name,
            'advisory_notes' => $advisory?->advisory_notes,
            'recommendation_reason' => $risk === null || $overstocked
                ? $stockReason
                : 'Batasi tangkapan agar populasi ikan ini bisa pulih.',
            'is_overstocked' => $overstocked,
            'alternatives' => [],
        ];
    }
}
