<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Customer/Cart', $this->buildCartPayload($request));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'string'],
            'quantity_kg' => ['required', 'numeric', 'gt:0'],
        ]);

        $qtyToAdd = round((float) $validated['quantity_kg'], 2);

        $product = Product::with('catchRecord.species')
            ->where('product_id', $validated['product_id'])
            ->first();

        if (! $product || ! $product->is_published) {
            return $this->errorResponse($request, 'Produk tidak tersedia di katalog.', 422);
        }

        $cart = $request->session()->get('cart', []);
        $currentQty = isset($cart[$product->product_id])
            ? (float) ($cart[$product->product_id]['quantity_kg'] ?? 0)
            : 0.0;

        $newQty = round($currentQty + $qtyToAdd, 2);
        $stock = (float) $product->stock_kg;

        if ($newQty > $stock) {
            $name = $product->catchRecord?->species?->name ?? 'Produk';
            return $this->errorResponse(
                $request,
                "Stok {$name} tidak mencukupi (tersedia {$stock} kg, total diminta {$newQty} kg).",
                422
            );
        }

        $cart[$product->product_id] = [
            'product_id' => $product->product_id,
            'quantity_kg' => $newQty,
        ];
        $request->session()->put('cart', $cart);

        return $this->successResponse($request, 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, string $productId): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity_kg' => ['required', 'numeric', 'gte:0'],
        ]);

        $newQty = round((float) $validated['quantity_kg'], 2);
        $cart = $request->session()->get('cart', []);

        if (! isset($cart[$productId])) {
            return $this->errorResponse($request, 'Item tidak ditemukan di keranjang.', 404);
        }

        if ($newQty === 0.0) {
            unset($cart[$productId]);
            $request->session()->put('cart', $cart);
            return $this->successResponse($request, 'Item dihapus dari keranjang.');
        }

        $product = Product::with('catchRecord.species')
            ->where('product_id', $productId)
            ->first();

        if (! $product || ! $product->is_published) {
            return $this->errorResponse($request, 'Produk sudah tidak tersedia.', 422);
        }

        $stock = (float) $product->stock_kg;
        if ($newQty > $stock) {
            $name = $product->catchRecord?->species?->name ?? 'Produk';
            return $this->errorResponse(
                $request,
                "Kuantitas melebihi stok {$name} yang tersedia (maksimal {$stock} kg).",
                422
            );
        }

        $cart[$productId]['quantity_kg'] = $newQty;
        $request->session()->put('cart', $cart);

        return $this->successResponse($request, 'Kuantitas berhasil diperbarui.');
    }

    public function destroy(Request $request, string $productId): JsonResponse|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (! isset($cart[$productId])) {
            return $this->errorResponse($request, 'Item tidak ditemukan di keranjang.', 404);
        }

        unset($cart[$productId]);
        $request->session()->put('cart', $cart);

        return $this->successResponse($request, 'Produk dihapus dari keranjang.');
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $request->session()->forget('cart');

        return $this->successResponse($request, 'Seluruh isi keranjang dikosongkan.');
    }

    public function buildCartPayload(Request $request): array
    {
        $rawCart = $request->session()->get('cart', []);
        if (! is_array($rawCart) || empty($rawCart)) {
            return [
                'items' => [],
                'summary' => [
                    'item_count' => 0,
                    'total_weight_kg' => 0.0,
                    'total_price' => 0.0,
                    'shipping_rate_per_kg' => CustomerCheckoutController::SHIPPING_FEE_PER_KG,
                    'shipping_fee' => 0.0,
                    'grand_total' => 0.0,
                ],
                'isEmpty' => true,
            ];
        }

        $ids = collect($rawCart)
            ->map(fn ($entry, $key) => is_array($entry) ? ($entry['product_id'] ?? $key) : $key)
            ->unique()
            ->values();

        $products = Product::with('catchRecord.species')
            ->whereIn('product_id', $ids)
            ->where('is_published', true)
            ->get()
            ->keyBy('product_id');

        $items = [];
        $cleaned = [];

        foreach ($rawCart as $key => $entry) {
            $productId = is_array($entry) ? ($entry['product_id'] ?? $key) : $key;
            $qty = is_array($entry) ? (float) ($entry['quantity_kg'] ?? 0) : (float) $entry;
            $product = $products->get($productId);

            if (! $product || $qty <= 0) {
                continue;
            }

            $price = (float) $product->price_per_kg;
            $subtotal = round($price * $qty, 2);

            $items[] = [
                'product_id' => $product->product_id,
                'species_name' => $product->catchRecord?->species?->name ?? 'Hasil Laut Segar',
                'price_per_kg' => $price,
                'quantity_kg' => $qty,
                'available_stock_kg' => (float) $product->stock_kg,
                'subtotal' => $subtotal,
            ];

            $cleaned[$product->product_id] = [
                'product_id' => $product->product_id,
                'quantity_kg' => $qty,
            ];
        }

        $request->session()->put('cart', $cleaned);

        $totalWeightKg = round((float) collect($items)->sum('quantity_kg'), 2);
        $totalPrice = round((float) collect($items)->sum('subtotal'), 2);
        $shippingFee = CustomerCheckoutController::calculateShippingFee($totalWeightKg);

        return [
            'items' => $items,
            'summary' => [
                'item_count' => count($items),
                'total_weight_kg' => $totalWeightKg,
                'total_price' => $totalPrice,
                'shipping_rate_per_kg' => CustomerCheckoutController::SHIPPING_FEE_PER_KG,
                'shipping_fee' => $shippingFee,
                'grand_total' => round($totalPrice + $shippingFee, 2),
            ],
            'isEmpty' => count($items) === 0,
        ];
    }

    private function successResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        $payload = $this->buildCartPayload($request);
        if ($request->wantsJson()) {
            return response()->json(['message' => $message, ...$payload]);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withErrors(['cart' => $message]);
    }
}