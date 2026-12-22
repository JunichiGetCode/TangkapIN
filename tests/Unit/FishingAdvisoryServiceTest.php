<?php

namespace Tests\Unit;

use App\Services\FishingAdvisoryService;
use PHPUnit\Framework\TestCase;

class FishingAdvisoryServiceTest extends TestCase
{
    private FishingAdvisoryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new FishingAdvisoryService();
    }

    public function test_tanpa_penjualan_tidak_direkomendasikan(): void
    {
        $this->assertNull(
            $this->service->classifyMarket(0, 50)
        );
    }

    public function test_permintaan_tinggi_dan_stok_rendah(): void
    {
        $this->assertSame(
            'rekomendasi_tinggi',
            $this->service->classifyMarket(10, 2)
        );
    }

    public function test_penjualan_dan_stok_seimbang(): void
    {
        $this->assertSame(
            'netral',
            $this->service->classifyMarket(10, 10)
        );
    }

    public function test_stok_menumpuk(): void
    {
        $this->assertSame(
            'dibatasi',
            $this->service->classifyMarket(5, 20)
        );
    }
}
