<?php

namespace Tests\Unit;

use App\Services\FishingAdvisoryService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FishingAdvisoryServiceTest extends TestCase
{
    #[DataProvider('marketConditions')]
    public function test_klasifikasi_mengutamakan_stok_etalase(
        float $soldKg,
        ?float $stockKg,
        ?string $trend,
        ?string $expectedPriority
    ): void {
        config([
            'fishing_advisory.high_stock_kg' => 50,
            'fishing_advisory.low_stock_kg' => 10,
            'fishing_advisory.minimum_demand_kg' => 5,
        ]);

        $priority = (new FishingAdvisoryService())->classifyMarket($soldKg, $stockKg, $trend);

        $this->assertSame($expectedPriority, $priority);
    }

    public static function marketConditions(): array
    {
        return [
            'tepat 50 kg tanpa penjualan' => [0, 50, null, 'dibatasi'],
            'di atas 50 kg meski penjualan tinggi' => [100, 51, 'naik', 'dibatasi'],
            'di bawah 50 kg tanpa penjualan' => [0, 49.99, null, null],
            'tepat 10 kg dengan permintaan tinggi' => [20, 10, 'naik', 'rekomendasi_tinggi'],
            'tepat 5 kg penjualan dengan stok rendah' => [5, 2.5, null, 'rekomendasi_tinggi'],
            'di bawah minimum permintaan' => [4.99, 2, 'naik', 'netral'],
            'permintaan stabil dengan stok di atas batas rendah' => [20, 12, 'stabil', 'netral'],
            'stok rendah dengan tren turun' => [20, 5, 'turun', 'netral'],
            'data stok belum ada' => [20, null, 'naik', null],
        ];
    }
}
