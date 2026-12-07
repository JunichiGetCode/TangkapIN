<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';

const props = defineProps({
    orders: {
        type: Array,
        default: () => [],
    },
    counts: {
        type: Object,
        default: () => ({
            all: 0,
            menunggu_pembayaran: 0,
            lunas: 0,
            dikirim: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            status: 'all',
            search: '',
        }),
    },
});

const currentTab = ref(props.filters.status || 'all');
const searchQuery = ref(props.filters.search || '');
const previewEmpty = ref(false);
let searchDebounce = null;

const applyFilters = () => {
    router.get(
        route('customer.pesanan'),
        {
            status: currentTab.value !== 'all' ? currentTab.value : undefined,
            search: searchQuery.value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const switchTab = (tab) => {
    previewEmpty.value = false;
    currentTab.value = tab;
    applyFilters();
};

const handleHeaderSearch = (value) => {
    searchQuery.value = value;
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        applyFilters();
    }, 300);
};

const resetFilters = () => {
    previewEmpty.value = false;
    currentTab.value = 'all';
    searchQuery.value = '';
    applyFilters();
};

const displayedOrders = computed(() => (previewEmpty.value ? [] : props.orders));

const tabs = computed(() => [
    { key: 'all', label: 'Semua', count: props.counts.all || 0 },
    { key: 'menunggu_pembayaran', label: 'Menunggu Pembayaran', count: props.counts.menunggu_pembayaran || 0 },
    { key: 'lunas', label: 'Lunas', count: props.counts.lunas || 0 },
    { key: 'dikirim', label: 'Dikirim', count: props.counts.dikirim || 0 },
]);

const statusPillStyle = (status) => {
    switch (status) {
        case 'menunggu_pembayaran':
            return 'bg-[#F6E6B8] text-[#5A4300]';
        case 'lunas':
            return 'bg-[#D3F0DC] text-[#14532D]';
        case 'dikirim':
            return 'bg-[#DBEAFE] text-[#1C398E]';
        default:
            return 'bg-[#F3F2EE] text-[#4A5F62]';
    }
};

// Detail Modal
const isDetailOpen = ref(false);
const selectedOrder = ref(null);

const openDetailModal = (order) => {
    selectedOrder.value = order;
    isDetailOpen.value = true;
};

const closeDetailModal = () => {
    isDetailOpen.value = false;
    selectedOrder.value = null;
};
</script>

<template>
    <Head title="Riwayat Pesanan TangkapIN" />

    <CustomerLayout
        activeMenu="pesanan"
        searchPlaceholder="Cari pesanan ..."
        @search="handleHeaderSearch"
    >
        <!-- Breadcrumb -->
        <nav class="flex h-10 items-center gap-2 text-[10px] tracking-[0.12px]">
            <span class="text-[#4A5F62]">Beranda</span>
            <span class="font-semibold text-[#4A5F62]">/</span>
            <span class="font-bold text-[#14282B]">Riwayat Pesanan</span>
        </nav>

        <!-- Page Heading + Preview Empty State Action -->
        <div class="flex flex-col justify-between gap-4 pt-4 sm:flex-row sm:items-end">
            <div>
                <h1 class="text-[28px] font-bold leading-[42px] tracking-[-0.32px] text-[#09090B]">
                    Riwayat Pesanan
                </h1>
                <p class="pt-1 text-[12px] leading-4 text-[#4A5F62]">
                    Pantau status dan lihat kembali pesanan hasil laut
                </p>
            </div>

            <button
                type="button"
                @click="previewEmpty = !previewEmpty"
                class="flex h-11 items-center justify-center px-2 text-[10px] tracking-[0.12px] text-[#4A5F62] underline transition hover:text-[#14282B]"
            >
                {{ previewEmpty ? 'Kembali ke daftar pesanan' : 'Pratinjau state kosong' }}
            </button>
        </div>

        <!-- Filter Tab Container -->
        <div class="pt-5 pb-1">
            <div class="flex flex-wrap items-start gap-2 rounded-2xl border border-[#E4E0D8] bg-white p-1.5">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    @click="switchTab(tab.key)"
                    class="flex h-10 items-center gap-2 rounded-xl px-3.5 text-[10px] font-semibold tracking-[0.12px] transition"
                    :class="
                        currentTab === tab.key
                            ? 'bg-[#0F2F33] text-white'
                            : 'text-[#4A5F62] hover:bg-[#F6F4F0] hover:text-[#14282B]'
                    "
                >
                    <span>{{ tab.label }}</span>
                    <span
                        class="flex h-4 min-w-[20px] items-center justify-center rounded-full px-1.5 text-[8px] font-bold tracking-[0.21px]"
                        :class="
                            currentTab === tab.key
                                ? 'bg-white/20 text-white'
                                : 'bg-[#F6F4F0] text-[#4A5F62]'
                        "
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Order Count Bar -->
        <div class="flex items-center justify-between pt-4">
            <span class="text-[12px] font-semibold text-[#09090B]">
                {{ displayedOrders.length }} Pesanan
            </span>
        </div>

        <!-- Orders List -->
        <section class="space-y-3 pt-3">
            <article
                v-for="order in displayedOrders"
                :key="order.order_id"
                class="overflow-hidden rounded-[19.2px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.04)]"
            >
                <!-- Card Top Header -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4E0D8] px-5 py-4">
                    <div>
                        <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                            ID Order
                        </p>
                        <p class="mt-1 text-[14px] font-bold leading-5 tracking-[-0.15px] text-[#09090B]">
                            {{ order.order_code }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <div class="text-right">
                            <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                Tanggal Pesanan
                            </p>
                            <p class="mt-1 text-[12px] font-semibold leading-4 text-[#09090B]">
                                {{ order.created_at_formatted }}
                            </p>
                        </div>

                        <!-- Status Pill -->
                        <span
                            class="inline-flex h-7 items-center gap-1.5 rounded-full px-2.5 text-[10px] font-semibold tracking-[0.12px]"
                            :class="statusPillStyle(order.status)"
                        >
                            <!-- Clock icon: Menunggu Pembayaran -->
                            <svg
                                v-if="order.status === 'menunggu_pembayaran'"
                                class="h-[13px] w-[13px]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="12" cy="12" r="9" />
                                <polyline points="12 7 12 12 15 14" />
                            </svg>

                            <!-- Check icon: Lunas -->
                            <svg
                                v-else-if="order.status === 'lunas'"
                                class="h-[13px] w-[13px]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                            >
                                <polyline points="20 6 9 17 4 12" />
                            </svg>

                            <!-- Truck icon: Dikirim -->
                            <svg
                                v-else-if="order.status === 'dikirim'"
                                class="h-[13px] w-[13px]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                viewBox="0 0 24 24"
                            >
                                <rect x="1" y="4" width="15" height="12" rx="1" />
                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                                <circle cx="5.5" cy="18.5" r="2" />
                                <circle cx="18.5" cy="18.5" r="2" />
                            </svg>

                            <span>{{ order.status_label }}</span>
                        </span>
                    </div>
                </div>

                <!-- Card Body: Ringkasan Item, Total, Lihat Detail -->
                <div class="flex flex-col justify-between gap-4 px-5 py-4 lg:flex-row lg:items-center">
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                            Ringkasan Item
                        </p>
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            <div
                                v-for="item in order.items"
                                :key="item.order_item_id"
                                class="flex items-center gap-2 rounded-xl bg-[#F6F4F0] px-2.5 py-2"
                            >
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#E4EDED] text-[8px] font-bold tracking-[0.21px] text-[#0F2F33]">
                                    {{ item.initials }}
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold leading-[15px] tracking-[0.12px] text-[#09090B]">
                                        {{ item.species_name }}
                                    </p>
                                    <p class="text-[8px] leading-3 tracking-[0.21px] text-[#4A5F62]">
                                        {{ item.quantity_formatted }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 lg:justify-end">
                        <div class="text-left lg:text-right">
                            <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                Total
                            </p>
                            <p class="mt-0.5 text-[16px] font-bold leading-6 tracking-[-0.31px] text-[#C2410C]">
                                {{ order.total_formatted }}
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="openDetailModal(order)"
                            class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-full border border-[#0F2F33] bg-white px-4 text-[10px] font-semibold tracking-[0.12px] text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white active:scale-95"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <span>Lihat Detail</span>
                        </button>
                    </div>
                </div>
            </article>

            <!-- Empty State -->
            <div
                v-if="displayedOrders.length === 0"
                class="flex flex-col items-center justify-center rounded-[19.2px] border border-[#E4E0D8] bg-white px-6 py-16 text-center shadow-[0px_3px_12px_rgba(38,57,59,0.04)]"
            >
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F6F4F0] text-[#4A5F62]">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7l8-4 8 4v10l-8 4-8-4V7z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7l8 4 8-4M12 11v10" />
                    </svg>
                </div>
                <h2 class="mt-4 text-[15px] font-bold text-[#09090B]">
                    Belum ada riwayat pesanan
                </h2>
                <p class="mt-1 max-w-md text-[12px] text-[#4A5F62]">
                    Pesanan hasil laut yang Anda buat akan muncul di sini beserta status pembayaran dan pengirimannya.
                </p>
                <button
                    v-if="previewEmpty || currentTab !== 'all' || searchQuery.trim() !== ''"
                    type="button"
                    @click="resetFilters"
                    class="mt-5 inline-flex h-10 items-center rounded-full border border-[#0F2F33] px-5 text-[10px] font-bold text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white"
                >
                    Tampilkan Semua Pesanan
                </button>
            </div>
        </section>

        <!-- Footer -->
        <div v-if="displayedOrders.length > 0" class="pt-4 text-center">
            <p class="text-[10px] tracking-[0.12px] text-[#4A5F62]">
                Semua riwayat pesanan telah ditampilkan.
            </p>
        </div>

        <!-- ═══════════════════════════════════════════════════ -->
        <!-- MODAL: Detail Pesanan Customer                      -->
        <!-- ═══════════════════════════════════════════════════ -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isDetailOpen && selectedOrder"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm"
                @click.self="closeDetailModal"
            >
                <div class="max-h-[90vh] w-full max-w-[620px] overflow-y-auto rounded-[20px] border border-[#E4E0D8] bg-white shadow-2xl">
                    <!-- Header -->
                    <div class="flex items-center justify-between border-b border-[#E4E0D8] bg-[#FBFAF8] px-6 py-4">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h3 class="text-[15px] font-bold text-[#09090B]">
                                    Detail Pesanan {{ selectedOrder.order_code }}
                                </h3>
                                <span
                                    class="inline-flex h-6 items-center rounded-full px-2.5 text-[10px] font-semibold"
                                    :class="statusPillStyle(selectedOrder.status)"
                                >
                                    {{ selectedOrder.status_label }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-[#4A5F62]">
                                {{ selectedOrder.created_at_formatted }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="closeDetailModal"
                            class="rounded-lg p-1.5 text-[#4A5F62] transition hover:bg-gray-100 hover:text-[#14282B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-5 p-6">
                        <!-- Shipping Address -->
                        <div class="rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] p-4">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                Alamat Pengiriman
                            </p>
                            <p class="mt-1.5 text-[12px] leading-relaxed text-[#09090B]">
                                {{ selectedOrder.shipping_address }}
                            </p>
                        </div>

                        <!-- Item Details -->
                        <div class="overflow-hidden rounded-xl border border-[#E4E0D8]">
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="bg-[#F3F2EE] text-[9px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                        <th class="px-4 py-3">Produk</th>
                                        <th class="px-4 py-3 text-right">Berat</th>
                                        <th class="px-4 py-3 text-right">Harga/Kg</th>
                                        <th class="px-4 py-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E4E0D8]">
                                    <tr v-for="item in selectedOrder.items" :key="item.order_item_id">
                                        <td class="px-4 py-3 text-[12px] font-semibold text-[#09090B]">
                                            {{ item.species_name }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-[11px] text-[#4A5F62]">
                                            {{ item.quantity_formatted }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-[11px] text-[#4A5F62]">
                                            {{ item.price_per_kg_formatted }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-[12px] font-bold text-[#09090B]">
                                            {{ item.subtotal_formatted }}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr v-if="selectedOrder.shipping_fee > 0" class="border-t border-[#E4E0D8] bg-[#FBFAF8]">
                                        <td colspan="3" class="px-4 py-2.5 text-right text-[11px] text-[#4A5F62]">
                                            Subtotal Produk
                                        </td>
                                        <td class="px-4 py-2.5 text-right text-[11px] font-semibold text-[#09090B]">
                                            {{ selectedOrder.subtotal_produk_formatted }}
                                        </td>
                                    </tr>
                                    <tr v-if="selectedOrder.shipping_fee > 0" class="bg-[#FBFAF8]">
                                        <td colspan="3" class="px-4 py-2 text-right text-[11px] text-[#4A5F62]">
                                            Biaya Pengiriman
                                        </td>
                                        <td class="px-4 py-2 text-right text-[11px] font-semibold text-[#09090B]">
                                            {{ selectedOrder.shipping_fee_formatted }}
                                        </td>
                                    </tr>
                                    <tr class="border-t border-[#E4E0D8] bg-[#FBFAF8]">
                                        <td colspan="3" class="px-4 py-3.5 text-right text-[12px] font-bold text-[#09090B]">
                                            Total Pembayaran
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-[15px] font-bold text-[#C2410C]">
                                            {{ selectedOrder.total_formatted }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-[#E4E0D8] bg-[#FBFAF8] px-6 py-4">
                        <button
                            type="button"
                            @click="closeDetailModal"
                            class="h-10 rounded-full border border-[#0F2F33] bg-white px-5 text-[11px] font-semibold text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </CustomerLayout>
</template>
