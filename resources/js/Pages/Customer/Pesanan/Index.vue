<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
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
let statusPollInterval = null;

// Sinkronkan filter saat navigasi browser (back/forward) atau query berubah
watch(
    () => props.filters,
    (newFilters) => {
        currentTab.value = newFilters?.status || 'all';
        searchQuery.value = newFilters?.search || '';
    },
    { deep: true }
);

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
    previewEmpty.value = false;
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

const hasActiveFilter = computed(
    () => currentTab.value !== 'all' || searchQuery.value.trim() !== ''
);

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
        case 'batal':
            return 'bg-[#F8D7D3] text-[#7A1F14]';
        default:
            return 'bg-[#F3F2EE] text-[#4A5F62]';
    }
};

const emptyStateTitle = computed(() => {
    if (previewEmpty.value || (props.counts.all === 0 && !hasActiveFilter.value)) {
        return 'Riwayat transaksi masih kosong';
    }
    if (searchQuery.value.trim() !== '') {
        return 'Pesanan tidak ditemukan';
    }
    return 'Belum ada pesanan pada kategori ini';
});

const emptyStateDescription = computed(() => {
    if (previewEmpty.value || (props.counts.all === 0 && !hasActiveFilter.value)) {
        return 'Anda belum pernah melakukan pemesanan hasil laut. Jelajahi katalog tangkapan segar kami dan mulai belanja sekarang.';
    }
    if (searchQuery.value.trim() !== '') {
        return `Tidak ada pesanan yang cocok dengan kata kunci "${searchQuery.value.trim()}".`;
    }
    const labelMap = {
        menunggu_pembayaran: 'Menunggu Pembayaran',
        lunas: 'Lunas',
        dikirim: 'Dikirim',
    };
    return `Belum ada pesanan dengan status ${labelMap[currentTab.value] || currentTab.value} saat ini.`;
});

// US-32 AC 3: Pembaruan status otomatis secara berkala (Webhook Midtrans -> Lunas, Admin -> Dikirim)
onMounted(() => {
    statusPollInterval = setInterval(() => {
        if (document.visibilityState === 'visible' && !previewEmpty.value) {
            router.reload({
                only: ['orders', 'counts', 'notifications'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 12000);
});

onUnmounted(() => {
    if (searchDebounce) clearTimeout(searchDebounce);
    if (statusPollInterval) clearInterval(statusPollInterval);
});
</script>

<template>
    <Head title="Riwayat Pesanan TangkapIN" />

    <CustomerLayout
        activeMenu="pesanan"
        searchPlaceholder="Cari pesanan ..."
        :initialSearch="searchQuery"
        @search="handleHeaderSearch"
    >
        <div class="mx-auto max-w-[1280px]">
            <!-- Breadcrumb -->
            <nav class="flex h-10 items-center gap-2 text-[10px] tracking-[0.12px]">
                <Link
                    :href="route('customer.katalog')"
                    class="text-[#4A5F62] transition hover:text-[#14282B]"
                >
                    Beranda
                </Link>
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
                        Pantau status dan lihat kembali pesanan hasil laut Anda.
                    </p>
                </div>

                <button
                    type="button"
                    @click="previewEmpty = !previewEmpty"
                    class="flex h-11 items-center justify-center self-start px-2 text-[10px] tracking-[0.12px] text-[#4A5F62] underline transition hover:text-[#14282B] sm:self-auto"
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

                <button
                    v-if="hasActiveFilter"
                    type="button"
                    @click="resetFilters"
                    class="text-[10px] font-semibold text-[#C2410C] transition hover:underline"
                >
                    Reset Filter
                </button>
            </div>

            <!-- Orders List -->
            <section class="space-y-3 pt-3">
                <article
                    v-for="order in displayedOrders"
                    :key="order.order_id"
                    class="overflow-hidden rounded-[19.2px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.04)] transition hover:border-[#D5CFC4]"
                >
                    <!-- Card Top Header -->
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4E0D8] px-5 py-4">
                        <div>
                            <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                ID Order
                            </p>
                            <Link
                                :href="route('customer.pesanan.show', order.order_id)"
                                class="mt-1 inline-block text-[14px] font-bold leading-5 tracking-[-0.15px] text-[#09090B] transition hover:text-[#C2410C]"
                            >
                                {{ order.order_code }}
                            </Link>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                Tanggal Pesanan
                            </p>
                            <p class="mt-1 text-[12px] font-semibold leading-4 text-[#09090B]">
                                {{ order.created_at_formatted }}
                            </p>
                        </div>

                        <!-- Status Pill -->
                        <span
                            class="inline-flex h-7 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-[10px] font-semibold tracking-[0.12px]"
                            :class="statusPillStyle(order.status)"
                        >
                            <!-- Clock icon: Menunggu Pembayaran -->
                            <svg
                                v-if="order.status === 'menunggu_pembayaran'"
                                class="h-[13px] w-[13px] shrink-0"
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
                                class="h-[13px] w-[13px] shrink-0"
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
                                class="h-[13px] w-[13px] shrink-0"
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

                            <!-- X icon: Batal -->
                            <svg
                                v-else
                                class="h-[13px] w-[13px] shrink-0"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="12" cy="12" r="9" />
                                <line x1="15" y1="9" x2="9" y2="15" />
                                <line x1="9" y1="9" x2="15" y2="15" />
                            </svg>

                            <span>{{ order.status_label }}</span>
                        </span>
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
                            <div class="min-w-[120px] text-left lg:text-right">
                                <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                    Total
                                </p>
                                <p class="mt-0.5 text-[16px] font-bold leading-6 tracking-[-0.31px] text-[#C2410C]">
                                    {{ order.total_formatted }}
                                </p>
                            </div>

                            <Link
                                :href="route('customer.pesanan.show', order.order_id)"
                                class="inline-flex h-11 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-full border border-[#0F2F33] bg-white px-4 text-[10px] font-semibold tracking-[0.12px] text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white active:scale-95"
                            >
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <span>Lihat Detail</span>
                            </Link>
                        </div>
                    </div>
                </article>

                <!-- Empty State (US-32 AC 4) -->
                <div
                    v-if="displayedOrders.length === 0"
                    class="flex flex-col items-center justify-center rounded-[19.2px] border border-[#E4E0D8] bg-white px-6 py-16 text-center shadow-[0px_3px_12px_rgba(38,57,59,0.04)]"
                >
                    <!-- Ilustrasi State Kosong -->
                    <div class="relative flex h-20 w-20 items-center justify-center rounded-3xl bg-[#E4EDED] text-[#0F2F33]">
                        <svg class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 10a4 4 0 0 1-8 0" />
                        </svg>
                        <span class="absolute -top-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-[#F58A5C] text-[10px] font-extrabold text-[#0F2F33]">
                            0
                        </span>
                    </div>

                    <h2 class="mt-5 text-[16px] font-bold text-[#09090B]">
                        {{ emptyStateTitle }}
                    </h2>
                    <p class="mt-1.5 max-w-md text-[12px] leading-relaxed text-[#4A5F62]">
                        {{ emptyStateDescription }}
                    </p>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <Link
                            :href="route('customer.katalog')"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-full bg-[#C2410C] px-6 text-[11px] font-bold text-white shadow-[0px_8px_18px_rgba(194,65,12,0.18)] transition hover:bg-[#a83709] active:scale-95"
                        >
                            <span>Mulai Belanja</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <polyline points="9 18 15 12 9 6" />
                            </svg>
                        </Link>

                        <button
                            v-if="previewEmpty || hasActiveFilter"
                            type="button"
                            @click="resetFilters"
                            class="inline-flex h-11 items-center rounded-full border border-[#0F2F33] bg-white px-5 text-[11px] font-semibold text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white"
                        >
                            Tampilkan Semua Pesanan
                        </button>
                    </div>
                </div>
            </section>

            <!-- Footer -->
            <div v-if="displayedOrders.length > 0" class="pt-4 text-center">
                <p class="text-[10px] tracking-[0.12px] text-[#4A5F62]">
                    Semua riwayat pesanan telah ditampilkan.
                </p>
            </div>
        </div>
    </CustomerLayout>
</template>
