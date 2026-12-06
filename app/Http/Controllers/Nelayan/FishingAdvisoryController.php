<?php

namespace App\Http\Controllers\Nelayan;

use App\Http\Controllers\Controller;
use App\Models\FishingAdvisory;
use App\Services\FishingAdvisoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FishingAdvisoryController extends Controller
{
    public function index(
        Request $request,
        FishingAdvisoryService $service
    ): Response {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $month = (int) ($validated['month'] ?? now()->month);
        $year = (int) ($validated['year'] ?? now()->year);

        $marketSummary = $service->marketSummary($year, $month);

        $savedAdvisories = FishingAdvisory::query()
            ->with('species')
            ->forPeriod($year, $month)
            ->get();

        $savedSpeciesIds = $savedAdvisories
            ->pluck('species_id')
            ->all();

        $automaticAdvisories = $marketSummary
            ->filter(fn ($item) => $item['priority_status'] !== null)
            ->reject(
                fn ($item) => in_array(
                    $item['species_id'],
                    $savedSpeciesIds,
                    true
                )
            )
            ->map(function ($item) {
                return [
                    'advisory_id' => 'auto-' . $item['species_id'],
                    'species' => [
                        'name' => $item['species_name'],
                    ],
                    'priority_status' => $item['priority_status'],
                    'estimated_price_per_kg' =>
                        $item['estimated_price_per_kg'],
                    'avg_absorption_days' =>
                        $item['avg_absorption_days'],
                    'demand_trend' => $item['demand_trend'],
                    'sustainability_status' => null,
                    'advisory_notes' =>
                        'Analisis pasar sementara. Waktu serapan '
                        . 'merupakan estimasi dari tanggal produk '
                        . 'dibuat hingga pesanan dibuat. '
                        . 'Status konservasi belum diverifikasi.',
                ];
            });

        $allAdvisories = $savedAdvisories
            ->concat($automaticAdvisories);

        return Inertia::render('Nelayan/FishingAdvisory', [
            'marketSummary' => $marketSummary->values(),

            'recommendations' => [
                'tinggi' => $allAdvisories
                    ->where('priority_status', 'rekomendasi_tinggi')
                    ->values(),

                'netral' => $allAdvisories
                    ->where('priority_status', 'netral')
                    ->values(),

                'dibatasi' => $allAdvisories
                    ->where('priority_status', 'dibatasi')
                    ->values(),
            ],

            'filters' => [
                'month' => $month,
                'year' => $year,
            ],

            'hasData' => $allAdvisories->isNotEmpty(),
        ]);
    }
}
