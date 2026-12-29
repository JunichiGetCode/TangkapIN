<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            item_count: 0,
            total_weight_kg: 0,
            total_price: 0,
            shipping_rate_per_kg: 5000,
            shipping_fee: 0,
            grand_total: 0,
        }),
    },
    isEmpty: {
        type: Boolean,
        default: true,
    },
    catalogUrl: {
        type: String,
        default: '/katalog',
    },
});

const page = usePage();

const draftQuantities = ref({});

const syncDrafts = (list) => {
    const map = {};
    (list || []).forEach((item) => {
        map[item.product_id] = String(item.quantity_kg);
    });
    draftQuantities.value = map;
};

syncDrafts(props.items);
watch(
    () => props.items,
    (nextItems) => syncDrafts(nextItems),
    { deep: true }
);

const localError = ref(null);
const busyId = ref(null);

const serverError = computed(() => localError.value || page.props.errors?.cart || null);
const flashSuccess = computed(() => page.props.flash?.success || null);
const cartIsEmpty = computed(() => props.isEmpty || !props.items || props.items.length === 0);

const formatRupiah = (amount) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(amount || 0));
};

const commitQuantityUpdate = (item) => {
    localError.value = null;
    const valStr = draftQuantities.value[item.product_id] ?? String(item.quantity_kg);
    const nextQty = Number(valStr);

    if (!Number.isFinite(nextQty) || nextQty < 0) {
        localError.value = 'Kuantitas (kg) tidak valid.';
        draftQuantities.value[item.product_id] = String(item.quantity_kg);
        return;
    }

    if (nextQty > Number(item.available_stock_kg)) {
        localError.value = `Kuantitas ${item.species_name} melebihi stok tersedia (maksimal ${item.available_stock_kg} kg).`;
        draftQuantities.value[item.product_id] = String(item.quantity_kg);
        return;
    }

    if (nextQty === Number(item.quantity_kg)) {
        return;
    }

    busyId.value = item.product_id;
    router.patch(
        `/cart/items/${encodeURIComponent(item.product_id)}`,
        { quantity_kg: nextQty },
        {
            preserveScroll: true,
            onError: (errs) => {
                localError.value = errs?.cart || errs?.quantity_kg || 'Gagal memperbarui kuantitas.';
                draftQuantities.value[item.product_id] = String(item.quantity_kg);
            },
            onFinish: () => {
                busyId.value = null;
            },
        }
    );
};

const handleRemoveItem = (productId) => {
    localError.value = null;
    busyId.value = productId;
    router.delete(`/cart/items/${encodeURIComponent(productId)}`, {
        preserveScroll: true,
        onFinish: () => {
            busyId.value = null;
        },
    });
};

const handleClearCart = () => {
    localError.value = null;
    busyId.value = '__clear__';
    router.delete('/cart/clear', {
        preserveScroll: true,
        onFinish: () => {
            busyId.value = null;
        },
    });
};
</script>

<template>
    <Head title="Keranjang Belanja - TangkapIN" />

    <CustomerLayout active-menu="keranjang" :cart-count="summary.item_count">
        <div class="mx-auto w-full max-w-6xl space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="mb-1 text-xs text-stone-400">
                        Beranda / <span class="font-medium text-stone-700">Keranjang</span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight text-stone-900">Keranjang Belanja</h1>
                    <p class="mt-0.5 text-sm text-stone-500">
                        Kelola kuantitas hasil laut (kg) sebelum melanjutkan ke checkout.
                    </p>
                </div>

                <button
                    v-if="!cartIsEmpty"
                    type="button"
                    @click="handleClearCart"
                    :disabled="busyId === '__clear__'"
                    class="rounded-xl border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50 disabled:opacity-50"
                >
                    {{ busyId === '__clear__' ? 'Mengosongkan...' : 'Kosongkan Keranjang' }}
                </button>
            </div>

            <div
                v-if="flashSuccess"
                role="status"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
            >
                {{ flashSuccess }}
            </div>

            <div
                v-if="serverError"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                {{ serverError }}
            </div>

            <div
                v-if="cartIsEmpty"
                class="rounded-2xl border border-stone-200/80 bg-white p-12 text-center shadow-xs"
            >
                <h2 class="text-lg font-bold text-stone-800">Keranjang belanja Anda masih kosong</h2>
                <p class="mt-1 text-sm text-stone-500">
                    Pilih produk hasil laut segar dari katalog untuk mulai berbelanja.
                </p>
                <div class="mt-6">
                    <Link
                        :href="catalogUrl"
                        class="inline-block rounded-xl bg-[#C84B11] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#a93d0c]"
                    >
                        Kembali ke Katalog Ikan
                    </Link>
                </div>
            </div>

            <div v-else class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs lg:col-span-2">
                    <table class="min-w-full divide-y divide-stone-100 text-sm">
                        <thead class="bg-[#FBF9F5] text-left text-xs font-semibold uppercase tracking-wider text-stone-500">
                            <tr>
                                <th class="px-5 py-3.5">Produk</th>
                                <th class="px-5 py-3.5">Harga / kg</th>
                                <th class="px-5 py-3.5">Kuantitas (kg)</th>
                                <th class="px-5 py-3.5">Subtotal</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="item in items" :key="item.product_id" class="hover:bg-stone-50/60">
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-stone-900">{{ item.species_name }}</div>
                                    <div class="text-xs text-stone-400">
                                        Stok tersedia: {{ item.available_stock_kg }} kg
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-stone-700">
                                    {{ formatRupiah(item.price_per_kg) }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="number"
                                            step="0.1"
                                            min="0"
                                            :max="item.available_stock_kg"
                                            :disabled="busyId === item.product_id"
                                            v-model="draftQuantities[item.product_id]"
                                            @blur="commitQuantityUpdate(item)"
                                            @keydown.enter.prevent="commitQuantityUpdate(item)"
                                            :aria-label="`Kuantitas kg ${item.species_name}`"
                                            class="w-20 rounded-lg border border-stone-200 px-2.5 py-1.5 text-sm text-stone-800 focus:border-[#C84B11] focus:outline-none"
                                        />
                                        <button
                                            type="button"
                                            :disabled="busyId === item.product_id"
                                            @click="commitQuantityUpdate(item)"
                                            class="rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-stone-700 transition hover:border-stone-300 hover:bg-stone-50 disabled:opacity-50"
                                        >
                                            {{ busyId === item.product_id ? '...' : 'Update' }}
                                        </button>
                                    </div>
                                </td>
                                <td class="px-5 py-4 font-bold text-stone-900">
                                    {{ formatRupiah(item.subtotal) }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <button
                                        type="button"
                                        :disabled="busyId === item.product_id"
                                        @click="handleRemoveItem(item.product_id)"
                                        class="rounded-lg px-2.5 py-1 text-xs font-semibold text-red-600 transition hover:bg-red-50 disabled:opacity-50"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="h-fit rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-stone-900">Ringkasan Belanja</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between text-stone-500">
                            <dt>Jumlah Jenis Produk</dt>
                            <dd class="font-semibold text-stone-800">{{ summary.item_count }} item</dd>
                        </div>
                        <div class="flex justify-between text-stone-500">
                            <dt>Total Berat</dt>
                            <dd class="font-semibold text-stone-800">{{ summary.total_weight_kg }} kg</dd>
                        </div>
                        <div class="flex justify-between text-stone-500">
                            <dt>Subtotal Produk</dt>
                            <dd class="font-semibold text-stone-800">{{ formatRupiah(summary.total_price) }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-500">
                            <dt>
                                Biaya Pengiriman
                                <span class="block text-[11px] text-stone-400">
                                    {{ formatRupiah(summary.shipping_rate_per_kg || 5000) }} / kg
                                </span>
                            </dt>
                            <dd class="font-semibold text-stone-800">
                                {{ formatRupiah(summary.shipping_fee ?? Math.round((summary.total_weight_kg || 0) * 5000)) }}
                            </dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-100 pt-3.5 text-base font-bold text-stone-900">
                            <dt>Estimasi Total</dt>
                            <dd class="text-[#C84B11]">
                                {{ formatRupiah(summary.grand_total ?? (Number(summary.total_price || 0) + Math.round((summary.total_weight_kg || 0) * 5000))) }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-6 space-y-2.5">
                        <Link
                            href="/checkout"
                            class="block w-full rounded-xl bg-[#C84B11] px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-[#a93d0c]"
                        >
                            Lanjut ke Checkout
                        </Link>
                        <Link
                            :href="catalogUrl"
                            class="block w-full rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-center text-sm font-semibold text-stone-700 transition hover:bg-stone-50"
                        >
                            Tambah Produk Lain
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </CustomerLayout>
</template>