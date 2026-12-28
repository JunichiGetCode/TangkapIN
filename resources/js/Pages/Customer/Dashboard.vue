<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';

const props = defineProps({
    products: {
        type: Array,
        default: () => [],
    },
    categories: {
        type: Array,
        default: () => [],
    },
    cart: {
        type: Object,
        default: () => ({
            items: [],
            summary: { item_count: 0, total_weight_kg: 0, total_price: 0 },
            isEmpty: true,
        }),
    },
    cartItemCount: {
        type: Number,
        default: 0,
    },
    heroImageUrl: {
        type: String,
        default: '/images/seafood/hero-seafood.jpg',
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || { name: 'Customer' });

const searchQuery = ref('');
const selectedCategory = ref('all');
const processingProductId = ref(null);
const updatingCartId = ref(null);
const actionMessage = ref('');
const actionError = ref('');

const formatRupiah = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
};

const formatKg = (value) => {
    const num = Number(value || 0);
    return Number.isInteger(num) ? String(num) : num.toFixed(1);
};

const filteredProducts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.products.filter((item) => {
        const matchesCategory =
            selectedCategory.value === 'all' || item.category_key === selectedCategory.value;

        if (!matchesCategory) {
            return false;
        }

        if (!q) {
            return true;
        }

        return (
            String(item.species_name || '').toLowerCase().includes(q) ||
            String(item.category_label || '').toLowerCase().includes(q)
        );
    });
});

const toggleCategory = (categoryKey) => {
    selectedCategory.value = selectedCategory.value === categoryKey ? 'all' : categoryKey;
};

const remainingStockForProduct = (product) => {
    const stock = Number(product.stock_kg || 0);
    const inCart = Number(product.current_cart_qty_kg || 0);
    return Math.max(0, Number((stock - inCart).toFixed(2)));
};

const addQuickToCart = (product) => {
    const remaining = remainingStockForProduct(product);
    if (remaining <= 0 || processingProductId.value === product.product_id) {
        return;
    }

    const qtyToAdd = remaining >= 1 ? 1 : remaining;
    processingProductId.value = product.product_id;
    actionError.value = '';
    actionMessage.value = '';

    router.post(
        '/cart/items',
        {
            product_id: product.product_id,
            quantity_kg: qtyToAdd,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                actionMessage.value = `${product.species_name} (+${formatKg(qtyToAdd)} kg) ditambahkan ke keranjang.`;
            },
            onError: (errors) => {
                actionError.value = errors.quantity_kg || errors.product_id || 'Gagal menambahkan produk ke keranjang.';
            },
            onFinish: () => {
                processingProductId.value = null;
            },
        }
    );
};

const updateCartItemQty = (item, delta) => {
    if (updatingCartId.value === item.product_id) return;

    const current = Number(item.quantity_kg || 0);
    const maxStock = Number(item.available_stock_kg || 0);
    const nextQty = Number((current + delta).toFixed(2));

    if (nextQty <= 0) {
        removeCartItem(item.product_id);
        return;
    }

    if (nextQty > maxStock) {
        return;
    }

    updatingCartId.value = item.product_id;
    router.patch(
        `/cart/items/${item.product_id}`,
        { quantity_kg: nextQty },
        {
            preserveScroll: true,
            onFinish: () => {
                updatingCartId.value = null;
            },
        }
    );
};

const removeCartItem = (productId) => {
    if (updatingCartId.value === productId) return;

    updatingCartId.value = productId;
    router.delete(`/cart/items/${productId}`, {
        preserveScroll: true,
        onFinish: () => {
            updatingCartId.value = null;
        },
    });
};

const cartItems = computed(() => props.cart?.items || []);
const cartSummary = computed(
    () => props.cart?.summary || { item_count: 0, total_weight_kg: 0, total_price: 0 }
);
const isCartEmpty = computed(() => cartItems.value.length === 0);
</script>

<template>
    <Head title="Beranda Customer - TangkapIN" />

    <CustomerLayout
        active-menu="beranda"
        :cart-count="cartItemCount"
        search-placeholder="Apa yang mau dicari ..."
        :initial-search="searchQuery"
        @search="searchQuery = $event"
    >
        <div class="grid grid-cols-1 gap-7 lg:grid-cols-[minmax(0,1fr)_285px] lg:items-start">
            <!-- Left Main Column -->
            <div class="min-w-0 space-y-6">
                <!-- Greeting Header -->
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-[1px] text-[#C2410C]">
                        SELAMAT DATANG
                    </p>
                    <h1 class="mt-1 text-[27px] font-extrabold leading-[1.2] tracking-[-0.6px] text-[#14282B]">
                        Halo, {{ user.name }}
                    </h1>
                    <p class="mt-1 text-[12px] text-[#4A5F62]">
                        Mau masak hasil laut segar apa hari ini?
                    </p>
                </div>

                <!-- Hero Banner -->
                <section class="overflow-hidden rounded-[18px] bg-[#0F2F33] shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-[1.35fr_1fr]">
                        <div class="flex flex-col justify-center px-6 py-7 sm:px-7">
                            <p class="text-[10px] font-extrabold uppercase tracking-[1px] text-[#F58A5C]">
                                PILIHAN NELAYAN HARI INI
                            </p>
                            <h2 class="mt-2 max-w-[330px] text-[24px] font-extrabold leading-[1.25] tracking-[-0.4px] text-white sm:text-[26px]">
                                Hasil laut segar, langsung dari nelayan
                            </h2>
                            <p class="mt-2.5 max-w-[360px] text-[12px] leading-[1.6] text-[#B8CBCC]">
                                Dipanen hari ini, ditimbang dengan jujur, dan dikirim dalam kondisi dingin dari nelayan terpercaya.
                            </p>
                        </div>

                        <div class="relative min-h-[190px] md:min-h-[225px]">
                            <img
                                :src="heroImageUrl"
                                alt="Beragam hasil laut segar di atas es"
                                class="h-full w-full object-cover"
                            />
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0F2F33]/50 via-transparent to-transparent md:block hidden" />
                        </div>
                    </div>
                </section>

                <!-- Inline Toast Feedback -->
                <div
                    v-if="actionMessage || actionError"
                    class="rounded-[12px] border px-4 py-2.5 text-[12px] font-semibold"
                    :class="
                        actionError
                            ? 'border-red-200 bg-red-50 text-red-700'
                            : 'border-[#94C5A1] bg-[#E4F5E9] text-[#14532D]'
                    "
                >
                    {{ actionError || actionMessage }}
                </div>

                <!-- Belanja Berdasarkan Kategori -->
                <section>
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <h2 class="text-[15px] font-extrabold text-[#14282B]">
                                Belanja Berdasarkan Kategori
                            </h2>
                            <p class="mt-1 text-[11px] text-[#4A5F62]">
                                Pilih hasil laut favorit Anda
                            </p>
                        </div>

                        <button
                            v-if="selectedCategory !== 'all'"
                            type="button"
                            class="text-[11px] font-bold text-[#C2410C] hover:underline"
                            @click="selectedCategory = 'all'"
                        >
                            Tampilkan semua
                        </button>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <button
                            v-for="cat in categories"
                            :key="cat.key"
                            type="button"
                            class="flex min-h-[70px] items-center gap-3 rounded-[15px] border px-3 py-2.5 text-left transition"
                            :class="
                                selectedCategory === cat.key
                                    ? 'border-[#C2410C] bg-[#FAE6DD]/35 ring-1 ring-[#C2410C]/25'
                                    : 'border-[#E4E0D8] bg-white hover:border-[#C2410C]/50'
                            "
                            @click="toggleCategory(cat.key)"
                        >
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[11px] transition"
                                :class="
                                    selectedCategory === cat.key
                                        ? 'bg-[#C2410C] text-white'
                                        : 'bg-[#E3EDED] text-[#0F2F33]'
                                "
                            >
                                <!-- Ikan Icon -->
                                <svg
                                    v-if="cat.key === 'ikan'"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.75"
                                        d="M21 12s-4.5 5-10 5c-3.5 0-6-2-8-5 2-3 4.5-5 8-5 5.5 0 10 5 10 5zm0 0l3-3m-3 3l3 3M7 11.5h.01"
                                    />
                                </svg>
                                <!-- Udang & Lobster Icon -->
                                <svg
                                    v-else-if="cat.key === 'udang-lobster'"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.75"
                                        d="M19 7c0 3.5-2.5 6-6 6H9a4 4 0 00-4 4v1m14-11c-1.5-2-4-2.5-6.5-1.5M19 7l2-2m-8 8c-2 0-4 1.5-4 4m6-4l1 4"
                                    />
                                </svg>
                                <!-- Kerang & Cumi Icon -->
                                <svg
                                    v-else-if="cat.key === 'kerang-cumi'"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.75"
                                        d="M12 4C8.5 4 6 7 6 10.5c0 2.5 1.5 4.5 3 5.5v4m3-16c3.5 0 6 3 6 6.5 0 2.5-1.5 4.5-3 5.5v4m-3-4v4"
                                    />
                                </svg>
                                <!-- Kepiting & Rajungan Icon -->
                                <svg
                                    v-else
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.75"
                                        d="M7 13a5 5 0 0110 0v2a3 3 0 01-3 3h-4a3 3 0 01-3-3v-2zm0 0L4 9m13 4l3-4M5 16l-2 2m16-2l2 2M9 11h.01M15 11h.01"
                                    />
                                </svg>
                            </span>

                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-[#14282B]">
                                    {{ cat.label }}
                                </p>
                                <p class="text-[10px] text-[#768789]">
                                    {{ cat.count }} produk
                                </p>
                            </div>
                        </button>
                    </div>
                </section>

                <!-- Tangkapan Terbaru -->
                <section>
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <h2 class="text-[18px] font-extrabold text-[#14282B]">
                                Tangkapan Terbaru
                            </h2>
                            <p class="mt-0.5 text-[11px] text-[#4A5F62]">
                                {{ filteredProducts.length }} produk segar tersedia
                            </p>
                        </div>

                        <Link
                            href="/katalog"
                            class="text-[11px] font-bold text-[#C2410C] hover:underline"
                        >
                            Lihat Katalog Lengkap &rarr;
                        </Link>
                    </div>

                    <div
                        v-if="filteredProducts.length === 0"
                        class="mt-4 rounded-[18px] border border-[#E4E0D8] bg-white p-10 text-center"
                    >
                        <p class="text-[13px] font-bold text-[#14282B]">
                            Tidak ada hasil laut yang sesuai
                        </p>
                        <p class="mt-1 text-[11px] text-[#4A5F62]">
                            Coba pilih kategori lain atau ubah kata kunci pencarian Anda.
                        </p>
                    </div>

                    <div
                        v-else
                        class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="product in filteredProducts"
                            :key="product.product_id"
                            class="group flex flex-col justify-between overflow-hidden rounded-[18px] border border-[#E4E0D8] bg-white transition hover:border-[#C2410C]/40 hover:shadow-sm"
                        >
                            <div>
                                <!-- Product Image -->
                                <div class="relative h-[160px] w-full overflow-hidden bg-[#F6F4F0]">
                                    <img
                                        :src="product.image_url"
                                        :alt="product.species_name"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                        :class="Number(product.stock_kg) <= 0 ? 'opacity-70 grayscale-[35%]' : ''"
                                    />

                                    <span
                                        class="absolute left-3 top-3 rounded-full px-2.5 py-1 text-[10px] font-extrabold text-white shadow-sm"
                                        :class="Number(product.stock_kg) > 0 ? 'bg-[#C2410C]' : 'bg-[#0F2F33]'"
                                    >
                                        {{ Number(product.stock_kg) > 0 ? 'Baru Dipanen' : 'Stok Habis' }}
                                    </span>

                                    <span
                                        v-if="Number(product.current_cart_qty_kg) > 0"
                                        class="absolute bottom-2.5 right-2.5 rounded-full bg-white/95 px-2.5 py-0.5 text-[10px] font-bold text-[#0F2F33] shadow-sm"
                                    >
                                        {{ formatKg(product.current_cart_qty_kg) }} kg di keranjang
                                    </span>
                                </div>

                                <!-- Product Info -->
                                <div class="px-4 pt-3.5">
                                    <p class="text-[10px] font-extrabold uppercase tracking-[0.4px] text-[#768789]">
                                        {{ product.category_label }}
                                    </p>
                                    <h3 class="mt-0.5 line-clamp-1 text-[14px] font-extrabold text-[#14282B]">
                                        {{ product.species_name }}
                                    </h3>
                                    <p class="mt-1.5 text-[15px] font-extrabold text-[#C2410C]">
                                        {{ formatRupiah(product.price_per_kg) }}
                                        <span class="text-[11px] font-medium text-[#4A5F62]">/ Kg</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Card Footer -->
                            <div class="mt-3.5 flex items-center justify-between gap-2 border-t border-[#E4E0D8]/70 px-4 py-3">
                                <div class="min-w-0 text-[10px] leading-relaxed">
                                    <p
                                        class="font-bold"
                                        :class="Number(product.stock_kg) > 0 ? 'text-[#14282B]' : 'text-[#C83223]'"
                                    >
                                        Stok {{ formatKg(product.stock_kg) }} Kg
                                    </p>
                                    <p class="text-[#768789]">
                                        {{ product.capture_date_formatted }}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    :disabled="remainingStockForProduct(product) <= 0 || processingProductId === product.product_id"
                                    :aria-label="`Tambah ${product.species_name} ke keranjang`"
                                    :title="
                                        Number(product.stock_kg) <= 0
                                            ? 'Stok habis'
                                            : remainingStockForProduct(product) <= 0
                                                ? 'Stok di keranjang sudah maksimal'
                                                : 'Tambah 1 kg ke keranjang'
                                    "
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition"
                                    :class="
                                        remainingStockForProduct(product) > 0
                                            ? 'bg-[#C2410C] text-white hover:bg-[#a93608] cursor-pointer'
                                            : 'bg-[#DFE3E1] text-[#768789] cursor-not-allowed'
                                    "
                                    @click="addQuickToCart(product)"
                                >
                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2.5"
                                            d="M12 5v14m-7-7h14"
                                        />
                                    </svg>
                                </button>
                            </div>
                        </article>
                    </div>
                </section>
            </div>

            <!-- Right Sticky Cart Panel -->
            <aside class="lg:sticky lg:top-6">
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between border-b border-[#E4E0D8] pb-3.5">
                        <div>
                            <h2 class="text-[15px] font-extrabold text-[#14282B]">
                                Keranjang Saya
                            </h2>
                            <p class="mt-0.5 text-[11px] text-[#4A5F62]">
                                {{ cartSummary.item_count }} produk dipilih
                            </p>
                        </div>

                        <Link
                            href="/cart"
                            class="text-[11px] font-bold text-[#C2410C] hover:underline"
                        >
                            Detail
                        </Link>
                    </div>

                    <!-- Empty Cart State -->
                    <div v-if="isCartEmpty" class="py-8 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#F6F4F0] text-[#768789]">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.75"
                                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
                                />
                            </svg>
                        </div>
                        <p class="mt-3 text-[13px] font-bold text-[#14282B]">
                            Keranjang masih kosong
                        </p>
                        <p class="mt-1 text-[11px] leading-relaxed text-[#4A5F62]">
                            Tambahkan hasil laut segar pilihan Anda.
                        </p>
                    </div>

                    <!-- Cart Items List -->
                    <div v-else class="max-h-[300px] divide-y divide-[#E4E0D8]/70 overflow-y-auto py-1">
                        <div
                            v-for="item in cartItems"
                            :key="item.product_id"
                            class="py-3"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-[12px] font-bold text-[#14282B]">
                                        {{ item.species_name }}
                                    </p>
                                    <p class="text-[10px] text-[#4A5F62]">
                                        {{ formatRupiah(item.price_per_kg) }} / kg
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="text-[10px] font-semibold text-[#768789] hover:text-[#C83223]"
                                    :disabled="updatingCartId === item.product_id"
                                    @click="removeCartItem(item.product_id)"
                                >
                                    Hapus
                                </button>
                            </div>

                            <div class="mt-2 flex items-center justify-between">
                                <div class="inline-flex items-center rounded-lg border border-[#E4E0D8] bg-[#FBFAF8]">
                                    <button
                                        type="button"
                                        class="px-2 py-0.5 text-[12px] font-bold text-[#14282B] hover:text-[#C2410C]"
                                        :disabled="updatingCartId === item.product_id"
                                        @click="updateCartItemQty(item, -1)"
                                    >
                                        -
                                    </button>
                                    <span class="px-2 text-[11px] font-bold text-[#14282B]">
                                        {{ formatKg(item.quantity_kg) }} kg
                                    </span>
                                    <button
                                        type="button"
                                        class="px-2 py-0.5 text-[12px] font-bold text-[#14282B] hover:text-[#C2410C] disabled:opacity-40"
                                        :disabled="updatingCartId === item.product_id || Number(item.quantity_kg) >= Number(item.available_stock_kg)"
                                        @click="updateCartItemQty(item, 1)"
                                    >
                                        +
                                    </button>
                                </div>

                                <span class="text-[12px] font-extrabold text-[#14282B]">
                                    {{ formatRupiah(item.subtotal) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Summary & Checkout CTA -->
                    <div class="mt-2 space-y-2 border-t border-[#E4E0D8] pt-3.5 text-[12px]">
                        <div class="flex items-center justify-between text-[#4A5F62]">
                            <span>Total berat</span>
                            <span class="font-bold text-[#14282B]">
                                {{ formatKg(cartSummary.total_weight_kg) }} Kg
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[#4A5F62]">
                            <span>Subtotal</span>
                            <span class="font-bold text-[#14282B]">
                                {{ formatRupiah(cartSummary.total_price) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between border-t border-[#E4E0D8]/70 pt-2 text-[14px] font-extrabold">
                            <span class="text-[#14282B]">Total</span>
                            <span class="text-[#C2410C]">
                                {{ formatRupiah(cartSummary.total_price) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button
                            v-if="isCartEmpty"
                            type="button"
                            disabled
                            class="w-full cursor-not-allowed rounded-full bg-[#C6CCCA] py-3 text-center text-[12px] font-extrabold text-white"
                        >
                            Checkout &rsaquo;
                        </button>
                        <Link
                            v-else
                            href="/checkout"
                            class="flex w-full items-center justify-center rounded-full bg-[#C2410C] py-3 text-center text-[12px] font-extrabold text-white transition hover:bg-[#a93608]"
                        >
                            Checkout &rsaquo;
                        </Link>
                    </div>
                </div>
            </aside>
        </div>
    </CustomerLayout>
</template>
