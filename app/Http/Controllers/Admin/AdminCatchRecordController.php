<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminCatchRecordController extends Controller
{
    /**
     * Display the catch records page.
     */
    public function index(Request $request)
    {
        $search = $request->input('search', '');
        $speciesId = $request->input('species_id', '');
        $userId = $request->input('user_id', '');
        $startDate = $request->input('start_date', '');
        $endDate = $request->input('end_date', '');

        $query = CatchRecord::with([
            'user:user_id,name,email',
            'species:species_id,name',
            'product:product_id,catch_id,is_published,stock_kg',
        ])
        ->orderByDesc('capture_date')
        ->orderByDesc('created_at');

        // Search filter (nelayan name or species name)
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })->orWhereHas('species', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                });
            });
        }

        // Species filter
        if ($speciesId) {
            $query->where('species_id', $speciesId);
        }

        // Nelayan filter
        if ($userId) {
            $query->where('user_id', $userId);
        }

        // Date range filter
        if ($startDate) {
            $query->where('capture_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('capture_date', '<=', $endDate);
        }

        $records = $query->get()->map(function ($c, $index) {
            return [
                'catch_id' => $c->catch_id,
                'index' => $index + 1,
                'user_id' => $c->user_id,
                'nelayan_name' => $c->user->name ?? 'Tidak Diketahui',
                'nelayan_email' => $c->user->email ?? '',
                'species_id' => $c->species_id,
                'species_name' => $c->species->name ?? 'Tidak Diketahui',
                'weight_kg' => (float) $c->weight_kg,
                'weight_formatted' => number_format($c->weight_kg, 1, ',', '.') . ' Kg',
                'capture_date' => $c->capture_date ? Carbon::parse($c->capture_date)->toDateString() : '',
                'capture_date_formatted' => $c->capture_date ? Carbon::parse($c->capture_date)->translatedFormat('d M Y') : '-',
                'has_product' => $c->product !== null,
                'is_published' => (bool) ($c->product?->is_published ?? false),
            ];
        });

        // Statistics
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();

        $totalWeight = CatchRecord::sum('weight_kg');
        $monthWeight = CatchRecord::whereBetween('capture_date', [$startOfMonth, $now])->sum('weight_kg');
        $activeNelayanCount = CatchRecord::distinct('user_id')->count('user_id');
        $speciesCaughtCount = CatchRecord::distinct('species_id')->count('species_id');

        // Dropdown options
        $nelayanList = User::where('role', 'nelayan')
            ->orderBy('name')
            ->get(['user_id', 'name', 'email']);

        $speciesList = FishSpecies::orderBy('name')
            ->get(['species_id', 'name']);

        return Inertia::render('Admin/DataPanen/Index', [
            'records' => $records,
            'totalCount' => $records->count(),
            'stats' => [
                'totalWeight' => number_format($totalWeight, 1, ',', '.') . ' Kg',
                'monthWeight' => number_format($monthWeight, 1, ',', '.') . ' Kg',
                'activeNelayanCount' => $activeNelayanCount,
                'speciesCaughtCount' => $speciesCaughtCount,
            ],
            'nelayanList' => $nelayanList,
            'speciesList' => $speciesList,
            'filters' => [
                'search' => $search,
                'species_id' => $speciesId,
                'user_id' => $userId,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    /**
     * Store a newly created catch record.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|uuid|exists:users,user_id',
            'species_id' => 'required|uuid|exists:fish_species,species_id',
            'weight_kg' => 'required|numeric|gt:0|max:100000',
            'capture_date' => 'required|date|before_or_equal:today',
        ], [
            'user_id.required' => 'Pilih nelayan yang melakukan panen.',
            'user_id.exists' => 'Nelayan yang dipilih tidak valid.',
            'species_id.required' => 'Pilih jenis spesies ikan.',
            'species_id.exists' => 'Spesies ikan yang dipilih tidak valid.',
            'weight_kg.required' => 'Berat hasil panen wajib diisi.',
            'weight_kg.numeric' => 'Berat harus berupa angka.',
            'weight_kg.gt' => 'Berat hasil panen harus lebih besar dari 0.',
            'weight_kg.max' => 'Berat panen melebihi batas wajar.',
            'capture_date.required' => 'Tanggal penangkapan wajib diisi.',
            'capture_date.before_or_equal' => 'Tanggal penangkapan tidak boleh melampaui hari ini.',
        ]);

        CatchRecord::create($validated);

        return redirect()->route('admin.panen.index')
            ->with('success', 'Data hasil panen berhasil dicatat.');
    }

    /**
     * Update the specified catch record.
     */
    public function update(Request $request, string $id)
    {
        $record = CatchRecord::findOrFail($id);

        $validated = $request->validate([
            'user_id' => 'required|uuid|exists:users,user_id',
            'species_id' => 'required|uuid|exists:fish_species,species_id',
            'weight_kg' => 'required|numeric|gt:0|max:100000',
            'capture_date' => 'required|date|before_or_equal:today',
        ], [
            'user_id.required' => 'Pilih nelayan yang melakukan panen.',
            'user_id.exists' => 'Nelayan yang dipilih tidak valid.',
            'species_id.required' => 'Pilih jenis spesies ikan.',
            'species_id.exists' => 'Spesies ikan yang dipilih tidak valid.',
            'weight_kg.required' => 'Berat hasil panen wajib diisi.',
            'weight_kg.numeric' => 'Berat harus berupa angka.',
            'weight_kg.gt' => 'Berat hasil panen harus lebih besar dari 0.',
            'weight_kg.max' => 'Berat panen melebihi batas wajar.',
            'capture_date.required' => 'Tanggal penangkapan wajib diisi.',
            'capture_date.before_or_equal' => 'Tanggal penangkapan tidak boleh melampaui hari ini.',
        ]);

        $record->update($validated);

        return redirect()->route('admin.panen.index')
            ->with('success', 'Data hasil panen berhasil diperbarui.');
    }

    /**
     * Remove the specified catch record.
     */
    public function destroy(string $id)
    {
        $record = CatchRecord::findOrFail($id);

        if ($record->product()->exists()) {
            return redirect()->route('admin.panen.index')
                ->with('error', 'Data panen tidak dapat dihapus karena sudah terdaftar di etalase produk.');
        }

        $record->delete();

        return redirect()->route('admin.panen.index')
            ->with('success', 'Data hasil panen berhasil dihapus.');
    }
}

