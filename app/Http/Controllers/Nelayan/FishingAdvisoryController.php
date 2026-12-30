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

        $advisories = FishingAdvisory::query()
            ->with('species')
            ->forPeriod($year, $month)
            ->get();

        $availableZones = $advisories->pluck('fishing_zone')
            ->filter(fn ($zone) => filled($zone))
            ->uniqueStrict()
            ->sort()
            ->values();

        $zoneInput = $request->validate([
            'zone' => ['nullable', 'string', Rule::in($availableZones->all())],
        ]);

        $zone = $zoneInput['zone'] ?? null;
        $cards = $service->recommendationCards($year, $month, $zone, $advisories);
        $groups = $cards->groupBy(fn ($card) => $card['priority_status'] ?? 'unclassified');

        return Inertia::render('Nelayan/FishingAdvisory', [
            'recommendations' => [
                'tinggi' => $groups->get('rekomendasi_tinggi', []),
                'netral' => $groups->get('netral', []),
                'dibatasi' => $groups->get('dibatasi', []),
            ],
            'unclassified' => $groups->get('unclassified', []),
            'hasData' => $cards->isNotEmpty(),
            'filters' => [
                'month' => $month,
                'year' => $year,
                'zone' => $zone,
            ],
            'availableZones' => $availableZones,
            'cleanLocalLabels' => app()->isLocal(),
        ]);
    }
}
