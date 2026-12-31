<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerDashboardController extends Controller
{
    /**
     * Menampilkan halaman Beranda (Homepage) Customer lengkap dengan hero banner,
     * filter kategori, etalase tangkapan terbaru, dan panel ringkasan keranjang.
     */
    public function index(Request $request, CartController $cartController): Response
    {
        $cart = $cartController->buildCartPayload($request);
        $cartQtyMap = [];

        foreach ($cart['items'] ?? [] as $item) {
            $pid = $item['product_id'] ?? null;
            if ($pid) {
                $cartQtyMap[$pid] = (float) ($item['quantity_kg'] ?? 0);
            }
        }

        $products = Product::with(['catchRecord.species', 'catchRecord.user:user_id,name'])
            ->published()
            ->get()
            ->sortByDesc(function (Product $product): string {
                $captureDate = $product->catchRecord?->capture_date?->format('Y-m-d') ?? '0000-00-00';
                $createdAt = $product->created_at?->toIso8601String() ?? '';

                return $captureDate . '|' . $createdAt;
            })
            ->map(fn (Product $product) => $product->toCatalogItem((float) ($cartQtyMap[$product->product_id] ?? 0)))
            ->values();

        $categoryDefinitions = [
            ['key' => 'ikan', 'label' => 'Ikan'],
            ['key' => 'udang-lobster', 'label' => 'Udang & Lobster'],
            ['key' => 'kerang-cumi', 'label' => 'Kerang & Cumi'],
            ['key' => 'kepiting-rajungan', 'label' => 'Kepiting & Rajungan'],
        ];

        $countsByCategory = $products->groupBy('category_key')->map->count();
        $categories = collect($categoryDefinitions)->map(fn (array $cat) => [
            'key' => $cat['key'],
            'label' => $cat['label'],
            'count' => (int) ($countsByCategory[$cat['key']] ?? 0),
        ])->values();

        return Inertia::render('Customer/Dashboard', [
            'products' => $products,
            'categories' => $categories,
            'cart' => $cart,
            'cartItemCount' => (int) ($cart['summary']['item_count'] ?? 0),
            'heroImageUrl' => '/images/seafood/hero-seafood.jpg',
        ]);
    }
}
