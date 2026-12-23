<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EconomicReportPreset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminEconomicReportPresetController extends Controller
{
    private const PERIOD_TYPES = [
        'daily',
        'weekly',
        'monthly',
        'yearly',
    ];

    /**
     * Membuat preset laporan ekonomi.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'period_type' => [
                'required',
                Rule::in(self::PERIOD_TYPES),
            ],
            'reference_date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ]);

        EconomicReportPreset::create([
            'name' => $validated['name'],
            'period_type' => $validated['period_type'],
            'reference_date' => $validated['reference_date'],
            'created_by' => $request->user()->user_id,
        ]);

        return redirect()->back()->with(
            'success',
            'Preset laporan berhasil disimpan.'
        );
    }

    /**
     * Memperbarui preset laporan.
     */
    public function update(
        Request $request,
        string $presetId
    ): RedirectResponse {
        $preset = EconomicReportPreset::where(
            'preset_id',
            $presetId
        )->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'period_type' => [
                'required',
                Rule::in(self::PERIOD_TYPES),
            ],
            'reference_date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ]);

        $preset->update($validated);

        return redirect()->back()->with(
            'success',
            'Preset laporan berhasil diperbarui.'
        );
    }

    /**
     * Menghapus preset laporan.
     * Tidak menghapus data panen maupun transaksi.
     */
    public function destroy(string $presetId): RedirectResponse
    {
        $preset = EconomicReportPreset::where(
            'preset_id',
            $presetId
        )->firstOrFail();

        $preset->delete();

        return redirect()->back()->with(
            'success',
            'Preset laporan berhasil dihapus.'
        );
    }
}