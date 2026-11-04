<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatchRecord;
use App\Models\FishSpecies;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminCatchRecordController extends Controller
{
    /**
     * Display the catch records page.
     * US-07: Filter & seleksi hasil tangkapan layak jual.
     */
    public function index(Request $request)
    {
        $search = $request->input('search', '');
        $speciesId = $request->input('species_id', '');
        $userId = $request->input('user_id', '');
        $startDate = $request->input('start_date', '');
        $endDate = $request->input('end_date', '');
        $statusFilter = $request->input('status', 'all'); // 'all' | 'unpublished' | 'published'

        $query = CatchRecord::with([
            'user:user_id,name,email',
            'species:species_id,name',
            'product:product_id,catch_id,price_per_kg,is_published,stock_kg',
        ])
        ->orderByDesc('capture_date')
        ->orderByDesc('created_at');

        // US-07 AC 1: Filter tangkapan belum dipublikasikan atau sudah tayang
        if ($statusFilter === 'unpublished') {
            $query->where(function ($q) {
                $q->whereDoesntHave('product')
                  ->orWhereHas('product', function ($pq) {
                      $pq->where('is_published', false);
                  });
            });
        } elseif ($statusFilter === 'published') {
            $query->whereHas('product', function ($pq) {
                $pq->where('is_published', true);
            });
        }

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

        // US-07 AC 2: Menampilkan spesies, berat, dan tanggal tangkapan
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
                'product' => $c->product ? [
                    'product_id' => $c->product->product_id,
                    'price_per_kg' => (float) $c->product->price_per_kg,
                    'price_formatted' => 'Rp ' . number_format($c->product->price_per_kg, 0, ',', '.'),
                    'stock_kg' => (float) $c->product->stock_kg,
                    'stock_formatted' => number_format($c->product->stock_kg, 1, ',', '.') . ' Kg',
                    'is_published' => (bool) $c->product->is_published,
                ] : null,
            ];
        });

        // Statistics
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();

        $totalWeight = CatchRecord::sum('weight_kg');
        $monthWeight = CatchRecord::whereBetween('capture_date', [$startOfMonth, $now])->sum('weight_kg');
        $activeNelayanCount = CatchRecord::distinct('user_id')->count('user_id');
        $speciesCaughtCount = CatchRecord::distinct('species_id')->count('species_id');

        // US-07: Tab badge counters
        $allCount = CatchRecord::count();
        $unpublishedCount = CatchRecord::where(function ($q) {
            $q->whereDoesntHave('product')
              ->orWhereHas('product', function ($pq) {
                  $pq->where('is_published', false);
              });
        })->count();
        $publishedCount = CatchRecord::whereHas('product', function ($pq) {
            $pq->where('is_published', true);
        })->count();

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
                'allCount' => $allCount,
                'unpublishedCount' => $unpublishedCount,
                'publishedCount' => $publishedCount,
            ],
            'nelayanList' => $nelayanList,
            'speciesList' => $speciesList,
            'filters' => [
                'search' => $search,
                'species_id' => $speciesId,
                'user_id' => $userId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => $statusFilter,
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

    /**
     * US-07 AC 3: Admin dapat memilih satu hasil tangkapan untuk dijadikan produk etalase.
     */
    public function jadikanProduk(Request $request, string $id)
    {
        $catch = CatchRecord::with('species')->findOrFail($id);

        $validated = $request->validate([
            'price_per_kg' => 'required|numeric|min:500|max:100000000',
            'stock_kg' => 'required|numeric|min:0.1|max:' . ($catch->weight_kg + 0.05),
            'is_published' => 'nullable|boolean',
        ], [
            'price_per_kg.required' => 'Harga per Kg wajib diisi.',
            'price_per_kg.numeric' => 'Harga per Kg harus berupa angka nominal.',
            'price_per_kg.min' => 'Harga per Kg minimal Rp 500.',
            'price_per_kg.max' => 'Harga per Kg melebihi batas wajar.',
            'stock_kg.required' => 'Jumlah stok yang dijual wajib diisi.',
            'stock_kg.numeric' => 'Stok harus berupa angka.',
            'stock_kg.min' => 'Stok minimal 0,1 Kg.',
            'stock_kg.max' => 'Stok tidak boleh melebihi berat hasil tangkapan (' . number_format($catch->weight_kg, 1, ',', '.') . ' Kg).',
        ]);

        $isPublished = $request->boolean('is_published', true);

        Product::updateOrCreate(
            ['catch_id' => $catch->catch_id],
            [
                'price_per_kg' => $validated['price_per_kg'],
                'stock_kg' => $validated['stock_kg'],
                'is_published' => $isPublished,
            ]
        );

        $statusText = $isPublished ? 'berhasil dipublikasikan ke etalase toko' : 'berhasil disimpan sebagai draf produk';

        return redirect()->back()
            ->with('success', "Hasil tangkapan {$catch->species->name} ({$validated['stock_kg']} Kg) {$statusText}.");
    }

    /**
     * US-09 (TAN-38): Mempublikasikan produk ke etalase.
     * Produk berstatus draf (sudah punya harga & stok) ditayangkan ke etalase.
     */
    public function publikasikan(string $id)
    {
        $catch = CatchRecord::with(['species', 'product'])->findOrFail($id);
        $product = $catch->product;
        $namaIkan = $catch->species->name ?? 'produk';

        if (! $product) {
            return redirect()->back()
                ->with('error', 'Hasil tangkapan ini belum dijadikan produk. Atur harga dan stok terlebih dahulu.');
        }

        if ($product->is_published) {
            return redirect()->back()
                ->with('error', "Produk {$namaIkan} sudah tayang di etalase.");
        }

        // Syarat produk layak tayang: harga & stok valid
        if ((float) $product->price_per_kg < 500 || (float) $product->stock_kg <= 0) {
            return redirect()->back()
                ->with('error', "Produk {$namaIkan} belum bisa dipublikasikan. Lengkapi harga (min. Rp 500/Kg) dan stok terlebih dahulu.");
        }

        $product->update(['is_published' => true]);

        return redirect()->back()
            ->with('success', "Produk {$namaIkan} berhasil dipublikasikan ke etalase.");
    }

    /**
     * US-09 (TAN-38): Membatalkan publikasi (produk kembali menjadi draf).
     */
    public function batalkanPublikasi(string $id)
    {
        $catch = CatchRecord::with(['species', 'product'])->findOrFail($id);
        $product = $catch->product;
        $namaIkan = $catch->species->name ?? 'produk';

        if (! $product || ! $product->is_published) {
            return redirect()->back()
                ->with('error', "Produk {$namaIkan} tidak sedang tayang di etalase.");
        }

        $product->update(['is_published' => false]);

        return redirect()->back()
            ->with('success', "Publikasi produk {$namaIkan} dibatalkan. Produk kembali menjadi draf.");
    }
}
