<?php

namespace App\Http\Controllers\Nelayan;

use App\Http\Controllers\Controller;
use App\Models\FishingAdvisory;
use App\Services\FishingAdvisoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

        // Zona hanya tersedia jika tercatat pada periode terpilih.
        $availableZones = FishingAdvisory::query()
            ->forPeriod($year, $month)
            ->whereNotNull('fishing_zone')
            ->where('fishing_zone', '!=', '')
            ->distinct()
            ->orderBy('fishing_zone')
            ->pluck('fishing_zone')
            ->values();

        $zoneInput = $request->validate([
            'zone' => [
                'nullable',
                'string',
                Rule::in($availableZones->all()),
            ],
        ]);

        $zone = $zoneInput['zone'] ?? null;

        $marketSummary = $service->marketSummary($year, $month);

        $savedQuery = FishingAdvisory::query()
            ->with('species')
            ->forPeriod($year, $month);

        if ($zone !== null && $zone !== '') {
            $savedQuery->where('fishing_zone', $zone);
        }

        $savedAdvisories = $savedQuery->get();

        // Status ekologis berisiko tidak boleh tampil
        // sebagai rekomendasi tangkapan tinggi.
        $savedCards = $savedAdvisories->map(function ($advisory) {
            $card = $advisory->toArray();

            if (in_array(
                $advisory->sustainability_status,
                ['waspada', 'overfished'],
                true
            )) {
                $card['priority_status'] = 'dibatasi';
            }

            return $card;
        });

        $savedSpeciesIds = $savedAdvisories
            ->pluck('species_id')
            ->all();

        // Analitik otomatis tidak mempunyai informasi zona.
        // Karena itu, jangan tampilkan sebagai hasil zona tertentu.
        $automaticCards = collect();

        if ($zone === null || $zone === '') {
            $automaticCards = $marketSummary
                ->filter(
                    fn ($item) => $item['priority_status'] !== null
                )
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
                        'fishing_zone' => null,
                        'season_name' => null,
                        'advisory_notes' =>
                            'Analisis pasar sementara berdasarkan '
                            . 'data penjualan dan stok. '
                            . 'Status konservasi belum diverifikasi.',
                    ];
                });
        }

        $allCards = $savedCards->concat($automaticCards);

        return Inertia::render('Nelayan/FishingAdvisory', [
            'marketSummary' => $marketSummary->values(),

            'recommendations' => [
                'tinggi' => $allCards
                    ->where('priority_status', 'rekomendasi_tinggi')
                    ->values(),

                'netral' => $allCards
                    ->where('priority_status', 'netral')
                    ->values(),

                'dibatasi' => $allCards
                    ->where('priority_status', 'dibatasi')
                    ->values(),
            ],

            'filters' => [
                'month' => $month,
                'year' => $year,
                'zone' => $zone,
            ],

            'availableZones' => $availableZones,
            'hasData' => $allCards->isNotEmpty(),
        ]);
    }
}
