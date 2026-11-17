<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FishSpecies;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminMasterDataController extends Controller
{
    /**
     * Display the fish species master data page.
     * US-17 & US-19: Kelola referensi kategori spesies ikan.
     */
    public function spesiesIndex(Request $request)
    {
        $search = $request->input('search', '');

        $query = FishSpecies::withCount('catchRecords')->orderBy('name');

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $species = $query->get()->map(function ($s, $index) {
            return [
                'species_id' => $s->species_id,
                'name' => $s->name,
                'description' => $s->description,
                'catch_records_count' => (int) $s->catch_records_count,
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
     * Store a new fish species category.
     * US-17: Menambah kategori spesies ikan
     * AC 1: Admin dapat mengisi nama dan deskripsi spesies (deskripsi opsional).
     * AC 2: Sistem menolak nama spesies yang sudah terdaftar (unique).
     */
    public function spesiesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:fish_species,name',
            'description' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Nama spesies ikan wajib diisi.',
            'name.unique' => 'Nama spesies sudah terdaftar di sistem.',
            'name.max' => 'Nama spesies maksimal 100 karakter.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        $species = FishSpecies::create([
            'name' => trim($validated['name']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('admin.master-data.spesies')
            ->with('success', 'Kategori spesies "' . $species->name . '" berhasil ditambahkan.');
    }

    /**
     * Update an existing fish species category.
     */
    public function spesiesUpdate(Request $request, string $id)
    {
        $species = FishSpecies::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:fish_species,name,' . $id . ',species_id',
            'description' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Nama spesies ikan wajib diisi.',
            'name.unique' => 'Nama spesies sudah terdaftar di sistem.',
            'name.max' => 'Nama spesies maksimal 100 karakter.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        $species->update([
            'name' => trim($validated['name']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('admin.master-data.spesies')
            ->with('success', 'Kategori spesies "' . $species->name . '" berhasil diperbarui.');
    }

    /**
     * Delete a fish species category.
     * US-19: Menghapus kategori spesies ikan
     * AC 1: Admin dapat memilih kategori yang akan dihapus.
     * AC 2: Sistem meminta konfirmasi sebelum menghapus (ditangani modal frontend).
     * AC 3: Sistem menolak penghapusan jika kategori masih dipakai data tangkapan.
     */
    public function spesiesDestroy(string $id)
    {
        $species = FishSpecies::findOrFail($id);

        // US-19 AC 3: Sistem menolak penghapusan jika kategori masih dipakai data tangkapan
        if ($species->catchRecords()->exists()) {
            return redirect()->route('admin.master-data.spesies')
                ->with('error', 'Kategori spesies "' . $species->name . '" tidak dapat dihapus karena masih digunakan pada data tangkapan.');
        }

        $speciesName = $species->name;
        $species->delete();

        return redirect()->route('admin.master-data.spesies')
            ->with('success', 'Kategori spesies "' . $speciesName . '" berhasil dihapus.');
    }
}
