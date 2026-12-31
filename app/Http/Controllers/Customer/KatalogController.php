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

        $products = Product::with(['catchRecord.species', 'catchRecord.user:user_id,name'])
            ->published()
            ->get()
            ->map(fn (Product $product) => $product->toCatalogItem((float) ($cartQtyMap[$product->product_id] ?? 0)))
            ->values();

        return Inertia::render('Customer/Katalog', [
            'products' => $products,
            'cartItemCount' => count(array_filter($cartQtyMap, fn ($q) => $q > 0)),
        ]);
    }
}