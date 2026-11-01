<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminMasterDataController extends Controller
{
    /**
     * Display the fish species master data page.
     */
    public function spesiesIndex(Request $request)
    {
        $search = $request->input('search', '');

        $query = FishSpecies::with(['catchRecords' => function ($q) {
            $q->orderByDesc('capture_date')->orderByDesc('created_at');
        }])->orderBy('name');

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $species = $query->get()->map(function ($s, $index) {
            $latestCatch = $s->catchRecords->first();
            $weight = $s->weight_kg ?? ($latestCatch ? (float) $latestCatch->weight_kg : null);
            $rawDate = $s->capture_date ? Carbon::parse($s->capture_date)->toDateString() : ($latestCatch ? Carbon::parse($latestCatch->capture_date)->toDateString() : null);

            return [
                'species_id' => $s->species_id,
                'name' => $s->name,
                'description' => $s->description,
                'weight_kg' => $weight !== null ? (float) $weight : null,
                'weight_formatted' => $weight !== null ? number_format($weight, 1, ',', '.') . ' Kg' : '-',
                'capture_date' => $rawDate,
                'capture_date_formatted' => $rawDate ? Carbon::parse($rawDate)->translatedFormat('d M Y') : '-',
                'index' => $index + 1,
            ];
        });

        $totalCount = FishSpecies::count();

        return Inertia::render('Admin/MasterData/SpesiesIkan', [
            'species' => $species,
            'totalCount' => $totalCount,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a new fish species and catch record.
     */
    public function spesiesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'weight_kg' => 'required|numeric|min:0.1|max:100000',
            'capture_date' => 'required|date|before_or_equal:today',
            'description' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Nama spesies ikan wajib diisi.',
            'name.max' => 'Nama spesies maksimal 100 karakter.',
            'weight_kg.required' => 'Berat ikan wajib diisi.',
            'weight_kg.numeric' => 'Berat ikan harus berupa angka.',
            'weight_kg.min' => 'Berat ikan minimal 0,1 Kg.',
            'weight_kg.max' => 'Berat ikan melebihi batas wajar.',
            'capture_date.required' => 'Tanggal tangkapan wajib diisi.',
            'capture_date.before_or_equal' => 'Tanggal tangkapan tidak boleh melampaui hari ini.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        // Simpan / Perbarui master spesies
        $species = FishSpecies::firstOrNew(['name' => $validated['name']]);
        if (!empty($validated['description'])) {
            $species->description = $validated['description'];
        }
        $species->weight_kg = $validated['weight_kg'];
        $species->capture_date = $validated['capture_date'];
        $species->save();

        // Simpan juga ke tabel catch_records
        $nelayan = User::where('role', 'nelayan')->first() ?? User::first();
        if ($nelayan) {
            CatchRecord::create([
                'user_id' => $nelayan->user_id,
                'species_id' => $species->species_id,
                'weight_kg' => $validated['weight_kg'],
                'capture_date' => $validated['capture_date'],
            ]);
        }

        return redirect()->route('admin.master-data.spesies')
            ->with('success', 'Data spesies berhasil disimpan.');
    }

    /**
     * Update an existing fish species and catch record.
     */
    public function spesiesUpdate(Request $request, string $id)
    {
        $species = FishSpecies::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:fish_species,name,' . $id . ',species_id',
            'weight_kg' => 'required|numeric|min:0.1|max:100000',
            'capture_date' => 'required|date|before_or_equal:today',
            'description' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Nama spesies wajib diisi.',
            'name.unique' => 'Nama spesies sudah terdaftar.',
            'name.max' => 'Nama spesies maksimal 100 karakter.',
            'weight_kg.required' => 'Berat ikan wajib diisi.',
            'weight_kg.numeric' => 'Berat ikan harus berupa angka.',
            'weight_kg.min' => 'Berat ikan minimal 0,1 Kg.',
            'weight_kg.max' => 'Berat ikan melebihi batas wajar.',
            'capture_date.required' => 'Tanggal tangkapan wajib diisi.',
            'capture_date.before_or_equal' => 'Tanggal tangkapan tidak boleh melampaui hari ini.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        $species->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? $species->description,
            'weight_kg' => $validated['weight_kg'],
            'capture_date' => $validated['capture_date'],
        ]);

        // Perbarui data tangkapan terbaru atau buat baru jika belum ada
        $latestCatch = $species->catchRecords()->latest('capture_date')->first();
        if ($latestCatch) {
            $latestCatch->update([
                'weight_kg' => $validated['weight_kg'],
                'capture_date' => $validated['capture_date'],
            ]);
        } else {
            $nelayan = User::where('role', 'nelayan')->first() ?? User::first();
            if ($nelayan) {
                CatchRecord::create([
                    'user_id' => $nelayan->user_id,
                    'species_id' => $species->species_id,
                    'weight_kg' => $validated['weight_kg'],
                    'capture_date' => $validated['capture_date'],
                ]);
            }
        }

        return redirect()->route('admin.master-data.spesies')
            ->with('success', 'Data spesies berhasil diperbarui.');
    }

    /**
     * Delete a fish species.
     */
    public function spesiesDestroy(string $id)
    {
        $species = FishSpecies::findOrFail($id);

        if ($species->catchRecords()->whereHas('product')->exists()) {
            return redirect()->route('admin.master-data.spesies')
                ->with('error', 'Spesies tidak dapat dihapus karena hasil tangkapannya sudah dipublikasikan di etalase.');
        }

        $species->catchRecords()->delete();
        $species->delete();

        return redirect()->route('admin.master-data.spesies')
            ->with('success', 'Spesies berhasil dihapus.');
    }
}
