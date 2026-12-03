<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $rawCart = $request->session()->get('cart', []);
        $cartQtyMap = [];

        if (is_array($rawCart)) {
            foreach ($rawCart as $key => $entry) {
                $pid = is_array($entry) ? ($entry['product_id'] ?? $key) : $key;
                $qty = is_array($entry) ? (float) ($entry['quantity_kg'] ?? 0) : (float) $entry;
                if ($qty > 0) {
                    $cartQtyMap[$pid] = round(($cartQtyMap[$pid] ?? 0) + $qty, 2);
                }
            }
        }

        $products = Product::with('catchRecord.species')
            ->where('is_published', true)
            ->get()
            ->map(function (Product $product) use ($cartQtyMap) {
                return [
                    'product_id' => $product->product_id,
                    'species_name' => $product->catchRecord?->species?->name ?? 'Hasil Laut Segar',
                    'price_per_kg' => (float) $product->price_per_kg,
                    'stock_kg' => (float) $product->stock_kg,
                    'current_cart_qty_kg' => (float) ($cartQtyMap[$product->product_id] ?? 0),
                ];
            })
            ->values();

        return Inertia::render('Customer/Katalog', [
            'products' => $products,
            'cartItemCount' => count(array_filter($cartQtyMap, fn ($q) => $q > 0)),
        ]);
    }
}