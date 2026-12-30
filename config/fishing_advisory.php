<?php

return [
    // Asumsi sementara TAN-74 per spesies, dijumlahkan dari etalase aktif.
    'high_stock_kg' => (float) env('FISHING_ADVISORY_HIGH_STOCK_KG', 50),
    'low_stock_kg' => (float) env('FISHING_ADVISORY_LOW_STOCK_KG', 10),

    // Minimum penjualan lunas dalam periode untuk mendukung prioritas tinggi.
    'minimum_demand_kg' => (float) env('FISHING_ADVISORY_MINIMUM_DEMAND_KG', 5),
];
