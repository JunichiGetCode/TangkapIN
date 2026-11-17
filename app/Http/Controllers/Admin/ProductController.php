<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['catchRecord.species'])
            ->latest()
            ->paginate(10)
            ->through(function ($product) {
                return [
                    'product_id' => $product->product_id,
                    'name' => $product->catchRecord?->species?->name ?? 'Nama ikan tidak tersedia',
                    'price_per_kg' => $product->price_per_kg,
                    'stock_kg' => $product->stock_kg,
                    'is_published' => $product->is_published,
                ];
            });

        return Inertia::render('Admin/Products', [
            'products' => $products,
        ]);
    }

    public function update(Request $request, string $productId)
    {
        $product = Product::findOrFail($productId);

        abort_unless($product->is_published, 403, 'Produk belum dipublikasikan.');

        $validated = $request->validate([
            'price_per_kg' => ['required', 'numeric', 'min:0.01'],
            'stock_kg' => ['required', 'numeric', 'min:0'],
        ]);

        $product->update($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Harga dan stok produk berhasil diperbarui.');
    }
}
