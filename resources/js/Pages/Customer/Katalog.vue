<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';
import AddToCartControl from '@/Components/Customer/AddToCartControl.vue';

const props = defineProps({
    products: {
        type: Array,
        default: () => [],
    },
    cartItemCount: {
        type: Number,
        default: 0,
    },
});

const searchQuery = ref('');
const selectedProduct = ref(null);

const filteredProducts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.products || [];
    return (props.products || []).filter((p) =>
        String(p.species_name || '').toLowerCase().includes(q)
    );
});

const hasActiveSearch = computed(() => searchQuery.value.trim().length > 0);

const openProductDetail = (product) => {
    selectedProduct.value = product;
};

const closeProductDetail = () => {
    selectedProduct.value = null;
};

const resetSearch = () => {
    searchQuery.value = '';
};

const formatRupiah = (amount) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(amount || 0));
};
</script>

<template>
    <Head title="Katalog Hasil Laut - TangkapIN" />

    <CustomerLayout
        active-menu="katalog"
        :cart-count="cartItemCount"
        search-placeholder="Cari spesies ikan atau hasil laut..."
        @search="(q) => (searchQuery = q)"
    >
        <div class="mx-auto w-full max-w-6xl space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="mb-1.5 text-[11px] font-medium text-[#86A4A6]">
                        Beranda / <span class="text-[#14282B]">Katalog</span>
                    </div>
                    <h1 class="text-[24px] font-bold tracking-tight text-[#14282B]">
                        Katalog Hasil Laut
                    </h1>
                    <p class="mt-1 text-[12px] text-[#4A5F62]">
                        Pilih kuantitas (kg) dan masukkan produk hasil laut segar ke keranjang belanja Anda.
                    </p>
                </div>

                <Link
                    href="/cart"
                    class="inline-flex items-center gap-2 rounded-[12px] border border-[#E4E0D8] bg-white px-4 py-2.5 text-[12px] font-semibold text-[#14282B] transition hover:border-[#C2410C] hover:text-[#C2410C]"
                >
                    <span>Lihat Keranjang</span>
                    <span
                        v-if="cartItemCount > 0"
                        class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-[#C2410C] px-1.5 text-[10px] font-bold text-white"
                    >
                        {{ cartItemCount }}
                    </span>
                </Link>
            </div>

            <!-- State Kosong (AC 5) -->
            <div
                v-if="!filteredProducts || filteredProducts.length === 0"
                data-testid="empty-catalog"
                class="rounded-[20px] border border-[#E4E0D8] bg-white p-10 text-center"
            >
                <p class="text-[14px] font-bold text-[#14282B]">
                    {{
                        hasActiveSearch
                            ? `Produk "${searchQuery}" tidak ditemukan`
                            : 'Belum ada produk hasil laut yang tersedia'
                    }}
                </p>
                <p class="mt-1.5 text-[12px] text-[#4A5F62]">
                    {{
                        hasActiveSearch
                            ? 'Coba periksa ejaan nama spesies atau reset pencarian untuk melihat seluruh katalog.'
                            : 'Silakan cek kembali beberapa saat lagi untuk hasil tangkapan terbaru.'
                    }}
                </p>
                <button
                    v-if="hasActiveSearch"
                    type="button"
                    data-testid="reset-search-btn"
                    @click="resetSearch"
                    class="mt-4 inline-flex items-center rounded-[12px] bg-[#C2410C] px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-[#9A3412]"
                >
                    Reset Pencarian
                </button>
            </div>

            <!-- Grid Katalog (AC 1, 2, 3) -->
            <div v-else class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="product in filteredProducts"
                    :key="product.product_id"
                    data-testid="catalog-card"
                    @click="openProductDetail(product)"
                    class="group flex cursor-pointer flex-col justify-between overflow-hidden rounded-[20px] border border-[#E4E0D8] bg-white transition hover:border-[#0F2F33]/30 hover:shadow-sm"
                >
                    <div>
                        <div class="relative h-[168px] w-full overflow-hidden bg-[#F6F4F0]">
                            <img
                                :src="product.image_url || '/images/seafood/hero-seafood.jpg'"
                                :alt="product.species_name"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                :class="Number(product.stock_kg) <= 0 ? 'opacity-70 grayscale-[35%]' : ''"
                            />
                            <span
                                data-testid="stock-badge"
                                class="absolute left-3 top-3 rounded-full px-2.5 py-1 text-[10px] font-extrabold text-white shadow-sm"
                                :class="Number(product.stock_kg) > 0 ? 'bg-[#C2410C]' : 'bg-[#0F2F33]'"
                            >
                                {{ Number(product.stock_kg) > 0 ? 'Baru Dipanen' : 'Stok Habis' }}
                            </span>
                        </div>

                        <div class="p-5 pb-0">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p
                                        v-if="product.category_label"
                                        class="text-[10px] font-extrabold uppercase tracking-[0.4px] text-[#768789]"
                                    >
                                        {{ product.category_label }}
                                    </p>
                                    <h2 class="mt-0.5 text-[14px] font-bold text-[#14282B]">
                                        {{ product.species_name }}
                                    </h2>
                                </div>
                                <span
                                    class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-semibold"
                                    :class="
                                        Number(product.stock_kg) > 0
                                            ? 'bg-[#FBFAF8] text-[#14282B] border border-[#E4E0D8]'
                                            : 'bg-red-50 text-red-700 border border-red-200'
                                    "
                                >
                                    Stok {{ product.stock_kg }} kg
                                </span>
                            </div>

                            <div class="mt-2.5 flex items-baseline justify-between gap-2">
                                <p class="text-[18px] font-extrabold text-[#C2410C]">
                                    {{ formatRupiah(product.price_per_kg) }}
                                    <span class="text-[11px] font-medium text-[#4A5F62]">/ kg</span>
                                </p>
                                <span
                                    v-if="product.capture_date_formatted && product.capture_date_formatted !== '-'"
                                    class="text-[10px] text-[#768789]"
                                >
                                    {{ product.capture_date_formatted }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mx-5 mb-5 mt-4 border-t border-[#E4E0D8]/70 pt-4" @click.stop>
                        <AddToCartControl
                            :product-id="product.product_id"
                            :species-name="product.species_name"
                            :available-stock-kg="Number(product.stock_kg)"
                            :current-cart-qty-kg="Number(product.current_cart_qty_kg ?? 0)"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Detail Produk (AC 4) -->
        <div
            v-if="selectedProduct"
            data-testid="product-detail-modal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2F33]/60 p-4 backdrop-blur-[1px]"
            @click.self="closeProductDetail"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-[20px] border border-[#E4E0D8] bg-white shadow-xl">
                <div class="relative h-56 w-full bg-[#F6F4F0]">
                    <img
                        :src="selectedProduct.image_url || '/images/seafood/hero-seafood.jpg'"
                        :alt="selectedProduct.species_name"
                        class="h-full w-full object-cover"
                    />
                    <span
                        class="absolute left-4 top-4 rounded-full px-3 py-1 text-[11px] font-extrabold text-white shadow-sm"
                        :class="Number(selectedProduct.stock_kg) > 0 ? 'bg-[#C2410C]' : 'bg-[#0F2F33]'"
                    >
                        {{ Number(selectedProduct.stock_kg) > 0 ? 'Baru Dipanen' : 'Stok Habis' }}
                    </span>
                    <button
                        type="button"
                        data-testid="close-detail-modal"
                        @click="closeProductDetail"
                        class="absolute right-4 top-4 rounded-full bg-white/90 px-3 py-1 text-[11px] font-semibold text-[#14282B] shadow-sm transition hover:bg-white"
                    >
                        Tutup
                    </button>
                </div>

                <div class="space-y-4 p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p
                                v-if="selectedProduct.category_label"
                                class="text-[10px] font-extrabold uppercase tracking-[0.4px] text-[#768789]"
                            >
                                {{ selectedProduct.category_label }}
                            </p>
                            <h3 class="mt-0.5 text-[20px] font-bold text-[#14282B]">
                                {{ selectedProduct.species_name }}
                            </h3>
                        </div>
                        <p class="text-right text-[18px] font-extrabold text-[#C2410C]">
                            {{ formatRupiah(selectedProduct.price_per_kg) }}
                            <span class="block text-[11px] font-medium text-[#4A5F62]">/ kg</span>
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 rounded-[14px] border border-[#E4E0D8] bg-[#FBFAF8] p-3.5 text-[12px]">
                        <div>
                            <p class="text-[10px] font-semibold uppercase text-[#768789]">Stok Tersedia</p>
                            <p class="mt-0.5 font-bold text-[#14282B]">{{ selectedProduct.stock_kg }} kg</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase text-[#768789]">Tanggal Tangkapan</p>
                            <p class="mt-0.5 font-bold text-[#14282B]">
                                {{ selectedProduct.capture_date_formatted || '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-[12px] text-[#4A5F62]">
                        <p class="font-bold text-[#14282B]">Kesegaran Hasil Tangkapan</p>
                        <p>
                            {{
                                selectedProduct.freshness_status ||
                                selectedProduct.freshness ||
                                'Hasil laut segar yang disimpan dengan rantai dingin standar TangkapIN.'
                            }}
                        </p>
                    </div>

                    <div class="space-y-1.5 text-[12px] text-[#4A5F62]">
                        <p class="font-bold text-[#14282B]">Deskripsi Produk</p>
                        <p>
                            {{
                                selectedProduct.description ||
                                `${selectedProduct.species_name} hasil tangkapan nelayan lokal yang siap diolah untuk kebutuhan rumah tangga maupun usaha kuliner.`
                            }}
                        </p>
                    </div>

                    <div class="border-t border-[#E4E0D8]/70 pt-4">
                        <AddToCartControl
                            :product-id="selectedProduct.product_id"
                            :species-name="selectedProduct.species_name"
                            :available-stock-kg="Number(selectedProduct.stock_kg)"
                            :current-cart-qty-kg="Number(selectedProduct.current_cart_qty_kg ?? 0)"
                        />
                    </div>
                </div>
            </div>
        </div>
    </CustomerLayout>
</template>