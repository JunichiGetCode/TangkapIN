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

const filteredProducts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.products || [];
    return (props.products || []).filter((p) =>
        String(p.species_name || '').toLowerCase().includes(q)
    );
});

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

            <div
                v-if="!filteredProducts || filteredProducts.length === 0"
                class="rounded-[20px] border border-[#E4E0D8] bg-white p-10 text-center text-[12px] text-[#4A5F62]"
            >
                Belum ada produk hasil laut yang sesuai atau tersedia di katalog.
            </div>

            <div v-else class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="product in filteredProducts"
                    :key="product.product_id"
                    class="group flex flex-col justify-between overflow-hidden rounded-[20px] border border-[#E4E0D8] bg-white transition hover:border-[#0F2F33]/30 hover:shadow-sm"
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

                    <div class="mx-5 mb-5 mt-4 border-t border-[#E4E0D8]/70 pt-4">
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
    </CustomerLayout>
</template>