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
        FishingAdvisoryService $advisoryService
    ): Response {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $month = (int) ($validated['month'] ?? now()->month);
        $year = (int) ($validated['year'] ?? now()->year);

        // Data analitik berdasarkan periode pilihan pengguna.
        $marketSummary = $advisoryService->marketSummary($year, $month);

        // Rekomendasi yang sudah tersimpan di database.
        $advisories = FishingAdvisory::query()
            ->with('species')
            ->forPeriod($year, $month)
            ->get();

        return Inertia::render('Nelayan/FishingAdvisory', [
            'marketSummary' => $marketSummary,

            'recommendations' => [
                'tinggi' => $advisories
                    ->where('priority_status', 'rekomendasi_tinggi')
                    ->values(),

                'netral' => $advisories
                    ->where('priority_status', 'netral')
                    ->values(),

                'dibatasi' => $advisories
                    ->where('priority_status', 'dibatasi')
                    ->values(),
            ],

            'filters' => [
                'month' => $month,
                'year' => $year,
            ],

            'hasData' => $advisories->isNotEmpty(),
        ]);
    }
}
