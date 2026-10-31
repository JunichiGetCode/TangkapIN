<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DataPanenController extends Controller
{
    /**
     * Display a listing of catch records.
     */
    public function index(Request $request)
    {
        $query = CatchRecord::with(['user:user_id,name', 'species:species_id,name'])
            ->orderByDesc('capture_date')
            ->orderByDesc('created_at');

        // Filter: Pencarian spesies atau nelayan
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('species', fn($s) => $s->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        // Filter: Spesies
        if ($request->filled('species_id')) {
            $query->where('species_id', $request->species_id);
        }

        // Filter: Tanggal
        if ($request->filled('date')) {
            $query->whereDate('capture_date', $request->date);
        }

        $catchRecords = $query->paginate(8)->withQueryString();

        // Daftar spesies & nelayan aktif (untuk filter & form)
        $speciesList = FishSpecies::orderBy('name')->get(['species_id', 'name']);
        $nelayanList = User::where('role', 'nelayan')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['user_id', 'name']);

        return Inertia::render('Admin/DataPanen', [
            'catchRecords' => $catchRecords->through(fn($c) => [
                'catch_id'      => $c->catch_id,
                'spesies'       => $c->species->name ?? '-',
                'spesies_id'    => $c->species_id,
                'berat'         => (float) $c->weight_kg,
                'tanggal'       => Carbon::parse($c->capture_date)->format('d M Y'),
                'capture_date'  => $c->capture_date->format('Y-m-d'),
                'nelayan'       => $c->user->name ?? '-',
                'nelayan_id'    => $c->user_id,
                'initials'      => $this->initials($c->user->name ?? ''),
            ]),
            'speciesList'   => $speciesList,
            'nelayanList'   => $nelayanList,
            'filters'       => $request->only(['search', 'species_id', 'date']),
        ]);
    }

    /**
     * Store a newly created catch record.
     * AC #2 + AC #3: data tersimpan beserta nelayan, menolak jika nelayan kosong.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'species_id'   => 'required|exists:fish_species,species_id',
            'weight_kg'    => 'required|numeric|min:0.01',
            'capture_date' => 'required|date|before_or_equal:today',
            // AC #1 & #3: nelayan wajib dipilih dari akun Nelayan aktif
            'user_id'      => [
                'required',
                'exists:users,user_id',
                function ($attribute, $value, $fail) {
                    $user = User::where('user_id', $value)
                        ->where('role', 'nelayan')
                        ->where('status', 'active')
                        ->first();
                    if (! $user) {
                        $fail('Nelayan yang dipilih tidak valid atau tidak aktif.');
                    }
                },
            ],
        ], [
            'species_id.required'   => 'Spesies wajib dipilih.',
            'weight_kg.required'    => 'Berat tangkapan wajib diisi.',
            'weight_kg.min'         => 'Berat minimal 0.01 Kg.',
            'capture_date.required' => 'Tanggal tangkap wajib diisi.',
            'capture_date.before_or_equal' => 'Tanggal tidak boleh lebih dari hari ini.',
            'user_id.required'      => 'Nelayan penginput wajib dipilih.', // AC #3
        ]);

        CatchRecord::create($validated);

        return redirect()->route('admin.data-panen.index')
            ->with('success', 'Data panen berhasil ditambahkan.');
    }

    /**
     * Update the specified catch record.
     */
    public function update(Request $request, string $id)
    {
        $record = CatchRecord::findOrFail($id);

        $validated = $request->validate([
            'species_id'   => 'required|exists:fish_species,species_id',
            'weight_kg'    => 'required|numeric|min:0.01',
            'capture_date' => 'required|date|before_or_equal:today',
            'user_id'      => [
                'required',
                'exists:users,user_id',
                function ($attribute, $value, $fail) {
                    $user = User::where('user_id', $value)
                        ->where('role', 'nelayan')
                        ->where('status', 'active')
                        ->first();
                    if (! $user) {
                        $fail('Nelayan yang dipilih tidak valid atau tidak aktif.');
                    }
                },
            ],
        ], [
            'user_id.required' => 'Nelayan penginput wajib dipilih.',
        ]);

        $record->update($validated);

        return redirect()->route('admin.data-panen.index')
            ->with('success', 'Data panen berhasil diperbarui.');
    }

    /**
     * Remove the specified catch record.
     */
    public function destroy(string $id)
    {
        $record = CatchRecord::findOrFail($id);
        $record->delete();

        return redirect()->route('admin.data-panen.index')
            ->with('success', 'Data panen berhasil dihapus.');
    }

    /**
     * Helper: buat inisial dari nama.
     */
    private function initials(string $name): string
    {
        $words = explode(' ', trim($name));
        $init  = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $init .= strtoupper($w[0] ?? '');
        }
        return $init ?: 'N';
    }
}

