<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    orders: {
        type: Array,
        default: () => [],
    },
    latestLunasOrder: {
        type: Object,
        default: null,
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

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success || null);
const flashError = computed(() => page.props.flash?.error || null);
const showFlash = ref(false);

watch(
    () => [flashSuccess.value, flashError.value],
    ([s, e]) => {
        if (s || e) {
            showFlash.value = true;
            setTimeout(() => {
                showFlash.value = false;
            }, 4500);
        }
    },
    { immediate: true }
);

const currentTab = ref(props.filters.status || 'all');
const searchQuery = ref(props.filters.search || '');
const previewEmpty = ref(false);
let searchDebounce = null;
let webhookPollInterval = null;

// Sinkronkan tab & pencarian apabila navigasi berasal dari dropdown notifikasi atau URL query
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
        route('admin.pesanan.index'),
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

const onSearchInput = () => {
    previewEmpty.value = false;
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

const hasActiveFilter = computed(() => currentTab.value !== 'all' || searchQuery.value.trim() !== '');
const displayedOrders = computed(() => (previewEmpty.value ? [] : props.orders));

// Pesanan lunas terbaru untuk banner notifikasi (AC 3)
const bannerLunasOrder = computed(() => {
    if (props.latestLunasOrder) return props.latestLunasOrder;
    const fromList = props.orders.find((o) => o.status === 'lunas');
    if (fromList) return fromList;
    const fromNotif = page.props.notifications?.items?.[0];
    return fromNotif ? { order_code: fromNotif.order_code } : null;
});

const handleBannerAction = () => {
    if (currentTab.value === 'lunas' && props.latestLunasOrder) {
        openDetailModal(props.latestLunasOrder);
        return;
    }
    switchTab('lunas');
};

const emptyStateDescription = computed(() => {
    if (previewEmpty.value) {
        return 'Ini adalah pratinjau tampilan saat belum ada pesanan masuk pada kategori yang dipilih.';
    }
    if (searchQuery.value.trim() !== '') {
        return `Tidak ditemukan pesanan untuk pencarian "${searchQuery.value.trim()}".`;
    }
    const labelMap = {
        menunggu_pembayaran: 'Menunggu Pembayaran',
        lunas: 'Lunas',
        dikirim: 'Dikirim',
    };
    if (currentTab.value !== 'all' && labelMap[currentTab.value]) {
        return `Belum ada pesanan berstatus ${labelMap[currentTab.value]} saat ini.`;
    }
    return 'Belum ada pesanan masuk dari Customer saat ini.';
});

// Tab sesuai AC 2 + style Mockup
const tabs = computed(() => [
    { key: 'all', label: 'Semua', count: props.counts.all || 0, showBadge: false },
    { key: 'menunggu_pembayaran', label: 'Menunggu Pembayaran', count: props.counts.menunggu_pembayaran || 0, showBadge: true },
    { key: 'lunas', label: 'Lunas', count: props.counts.lunas || 0, showBadge: true },
    { key: 'dikirim', label: 'Dikirim', count: props.counts.dikirim || 0, showBadge: false },
]);

// Badge style sesuai Mockup Admin Fitur Pesanan & Logistik
const statusBadgeClass = (status) => {
    switch (status) {
        case 'lunas':
            return 'bg-[#D3F0DC] text-[#14532D]';
        case 'dikirim':
            return 'bg-[#D6E4F2] text-[#1E3A5F]';
        case 'menunggu_pembayaran':
            return 'bg-[#F6E6B8] text-[#5A4300]';
        case 'batal':
            return 'bg-[#F8D7D3] text-[#7A1F14]';
        default:
            return 'bg-[#F3F2EE] text-[#4A5F62]';
    }
};

const statusDotClass = (status) => {
    switch (status) {
        case 'lunas':
            return 'bg-[#14532D]';
        case 'dikirim':
            return 'bg-[#1E3A5F]';
        case 'menunggu_pembayaran':
            return 'bg-[#5A4300]';
        case 'batal':
            return 'bg-[#7A1F14]';
        default:
            return 'bg-[#4A5F62]';
    }
};

const paymentTextClass = (status) => {
    if (status === 'lunas' || status === 'dikirim') return 'text-[#14532D]';
    if (status === 'batal') return 'text-[#7A1F14]';
    return 'text-[#5A4300]';
};

// Modal Detail Pesanan (AC 4)
const isDetailModalOpen = ref(false);
const selectedOrder = ref(null);

const openDetailModal = (order) => {
    selectedOrder.value = order;
    isDetailModalOpen.value = true;
};

const closeDetailModal = () => {
    isDetailModalOpen.value = false;
    selectedOrder.value = null;
};

// Modal Konfirmasi Tandai Dikirim (AC 5)
const isShipConfirmOpen = ref(false);
const orderToShip = ref(null);
const isUpdatingShipping = ref(false);

const openShipConfirmModal = (order) => {
    orderToShip.value = order;
    isShipConfirmOpen.value = true;
};

const closeShipConfirmModal = () => {
    isShipConfirmOpen.value = false;
    orderToShip.value = null;
};

const confirmMarkAsShipped = () => {
    if (!orderToShip.value || isUpdatingShipping.value) return;

    isUpdatingShipping.value = true;
    const targetOrderId = orderToShip.value.order_id;

    router.patch(
        route('admin.pesanan.mark-shipped', targetOrderId),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                if (selectedOrder.value && selectedOrder.value.order_id === targetOrderId) {
                    closeDetailModal();
                }
            },
            onFinish: () => {
                isUpdatingShipping.value = false;
                closeShipConfirmModal();
            },
        }
    );
};

// Tutup modal dengan tombol Escape & auto-sync berkala untuk pembaruan Webhook Midtrans (AC 3)
const handleKeydown = (event) => {
    if (event.key !== 'Escape') return;
    if (isShipConfirmOpen.value) {
        closeShipConfirmModal();
    } else if (isDetailModalOpen.value) {
        closeDetailModal();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    webhookPollInterval = setInterval(() => {
        if (
            document.visibilityState === 'visible' &&
            !isDetailModalOpen.value &&
            !isShipConfirmOpen.value &&
            !isUpdatingShipping.value
        ) {
            router.reload({
                only: ['orders', 'latestLunasOrder', 'counts', 'notifications'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 15000);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    if (searchDebounce) clearTimeout(searchDebounce);
    if (webhookPollInterval) clearInterval(webhookPollInterval);
});
</script>

<template>
    <Head title="Pesanan & Logistik TangkapIN" />

    <AdminLayout activeMenu="pesanan" :showHeaderSearch="false">
        <!-- Breadcrumb Header sesuai Mockup -->
        <template #header-title>
            <div class="flex items-center gap-2 text-[11px] font-bold text-[#4A5F62]">
                <span>Admin</span>
                <span class="text-[#A7AFAE]">/</span>
                <span class="text-[#14282B]">Pesanan &amp; Logistik</span>
            </div>
        </template>

        <div class="mx-auto max-w-[1500px]">
            <!-- Flash Notification -->
            <transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="transform -translate-y-2 opacity-0"
                enter-to-class="transform translate-y-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="transform translate-y-0 opacity-100"
                leave-to-class="transform -translate-y-2 opacity-0"
            >
                <div
                    v-if="showFlash && flashSuccess"
                    class="mb-5 flex items-center justify-between rounded-[15px] border border-[#94C5A1] bg-[#E4F5E9] px-5 py-3.5 text-[11px] font-bold text-[#14532D] shadow-sm"
                >
                    <div class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 text-[#14532D]" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ flashSuccess }}</span>
                    </div>
                    <button
                        type="button"
                        @click="showFlash = false"
                        class="rounded p-1 text-[#14532D]/70 transition hover:bg-[#14532D]/10 hover:text-[#14532D]"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>
            </transition>

            <transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="transform -translate-y-2 opacity-0"
                enter-to-class="transform translate-y-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="transform translate-y-0 opacity-100"
                leave-to-class="transform -translate-y-2 opacity-0"
            >
                <div
                    v-if="showFlash && flashError"
                    class="mb-5 flex items-center justify-between rounded-[15px] border border-[#E5AAA2] bg-[#F8D7D3] px-5 py-3.5 text-[11px] font-bold text-[#7A1F14] shadow-sm"
                >
                    <div class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 text-[#7A1F14]" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ flashError }}</span>
                    </div>
                    <button
                        type="button"
                        @click="showFlash = false"
                        class="rounded p-1 text-[#7A1F14]/70 transition hover:bg-[#7A1F14]/10 hover:text-[#7A1F14]"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>
            </transition>

            <!-- Heading sesuai Mockup -->
            <div>
                <h1 class="text-[28px] font-extrabold leading-[34px] tracking-[-0.7px] text-[#14282B]">
                    Pesanan &amp; Logistik
                </h1>
                <p class="mt-1.5 text-[11px] font-normal leading-4 text-[#4A5F62]">
                    Pantau pembayaran dan proses pengiriman pesanan customer.
                </p>
            </div>

            <!-- Banner Notifikasi Pesanan Lunas Baru (AC 3 & Mockup) -->
            <div v-if="(counts.lunas || 0) > 0" class="pt-[22px]">
                <div class="flex min-h-[70px] flex-wrap items-center justify-between gap-4 rounded-[15px] border border-[#94C5A1] bg-[#E4F5E9] px-[18px] py-3.5">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-full bg-[#D3F0DC] text-[#14532D]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <polyline points="20 6 9 17 4 12" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold leading-4 text-[#14532D]">
                                {{ counts.lunas }} pesanan baru berstatus Lunas
                            </p>
                            <p class="mt-0.5 text-[9px] font-normal leading-3 text-[#42664D]">
                                {{ bannerLunasOrder ? `Pesanan ${bannerLunasOrder.order_code} siap diproses oleh tim logistik.` : 'Pesanan lunas via Midtrans siap diproses oleh tim logistik.' }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="handleBannerAction"
                        class="flex h-10 shrink-0 items-center justify-center rounded-xl px-3 text-[10px] font-extrabold text-[#14532D] transition hover:bg-[#D3F0DC]"
                    >
                        Lihat Pesanan
                    </button>
                </div>
            </div>

            <!-- Section Card Utama sesuai Mockup -->
            <section class="mt-4 overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                <!-- 1. Tab List Bar (height 67px) -->
                <div class="flex flex-wrap items-end gap-[28px] border-b border-[#E4E0D8] px-[22px]">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        @click="switchTab(tab.key)"
                        class="relative flex h-[67px] items-center gap-2 px-[3px] text-[11px] font-extrabold transition focus:outline-none"
                        :class="currentTab === tab.key ? 'text-[#C2410C]' : 'text-[#4A5F62] hover:text-[#14282B]'"
                    >
                        <span>{{ tab.label }}</span>
                        <span
                            v-if="tab.showBadge"
                            class="inline-flex h-5 min-w-[21px] items-center justify-center rounded-full px-1.5 text-[8px] font-extrabold"
                            :class="currentTab === tab.key ? 'bg-[#FAE6DD] text-[#C2410C]' : 'bg-[#FAE6DD]/70 text-[#C2410C]'"
                        >
                            {{ tab.count }}
                        </span>
                        <span
                            v-if="currentTab === tab.key"
                            class="absolute right-0 bottom-0 left-0 h-[3px] rounded-t-[3px] bg-[#C2410C]"
                        ></span>
                    </button>
                </div>

                <!-- 2. Sub-header Daftar Pesanan + Search Customer (AC 2) -->
                <div class="flex min-h-[70px] flex-col justify-between gap-3 px-[21px] py-[14px] sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-[12px] font-bold leading-[18px] text-[#14282B]">
                            Daftar Pesanan
                        </h2>
                        <p class="mt-1 text-[9px] font-normal leading-[14px] text-[#4A5F62]">
                            {{ displayedOrders.length }} pesanan ditemukan
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <div class="relative flex items-center">
                            <svg
                                class="absolute left-3 h-3.5 w-3.5 text-[#738587]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="11" cy="11" r="8" />
                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            </svg>
                            <input
                                v-model="searchQuery"
                                @input="onSearchInput"
                                @keyup.enter="applyFilters"
                                type="text"
                                placeholder="Cari nama customer..."
                                class="h-[36px] w-[220px] rounded-lg border border-[#E4E0D8] bg-[#FBFAF8] pl-8 pr-3 text-[10px] text-[#14282B] placeholder:text-[#4A5F62]/60 focus:border-[#C2410C] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                            />
                        </div>

                        <button
                            v-if="hasActiveFilter"
                            type="button"
                            @click="resetFilters"
                            class="h-[36px] rounded-lg border border-[#E4E0D8] bg-white px-3 text-[10px] font-bold text-[#4A5F62] transition hover:bg-[#F6F4F0] hover:text-[#14282B]"
                        >
                            Reset
                        </button>
                    </div>
                </div>

                <!-- 3. Tabel Daftar Pesanan (6 Kolom sesuai Mockup) -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-[#F3F2EE] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">
                                <th class="h-[43px] px-[17px] font-extrabold">Id Order</th>
                                <th class="h-[43px] px-[17px] font-extrabold">Customer</th>
                                <th class="h-[43px] px-[17px] font-extrabold">Total</th>
                                <th class="h-[43px] px-[17px] font-extrabold">Status</th>
                                <th class="h-[43px] px-[17px] font-extrabold">Pembayaran</th>
                                <th class="h-[43px] px-[17px] font-extrabold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="order in displayedOrders"
                                :key="order.order_id"
                                class="border-t border-[#E4E0D8] transition hover:bg-[#FAF9F7]"
                            >
                                <!-- Kolom 1: Id Order + Tanggal Transaksi -->
                                <td class="h-[67px] px-[17px]">
                                    <div class="text-[10px] font-extrabold leading-[14px] text-[#14282B]">
                                        {{ order.order_code }}
                                    </div>
                                    <div class="pt-1 text-[8px] font-semibold leading-[11px] text-[#4A5F62]">
                                        {{ order.created_at_short }}
                                    </div>
                                </td>

                                <!-- Kolom 2: Customer Avatar & Nama -->
                                <td class="h-[67px] px-[17px]">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-full bg-[#E4EDED] text-[8px] font-extrabold text-[#0F2F33]">
                                            {{ order.customer_initials }}
                                        </div>
                                        <span class="text-[10px] font-extrabold leading-[14px] text-[#14282B]">
                                            {{ order.customer_name }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Kolom 3: Total -->
                                <td class="h-[67px] whitespace-nowrap px-[17px]">
                                    <span class="text-[10px] font-extrabold leading-[14px] text-[#14282B]">
                                        {{ order.total_formatted }}
                                    </span>
                                </td>

                                <!-- Kolom 4: Status Badge -->
                                <td class="h-[67px] whitespace-nowrap px-[17px]">
                                    <span
                                        class="inline-flex h-[27px] items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-[8px] font-extrabold"
                                        :class="statusBadgeClass(order.status)"
                                    >
                                        <span class="h-[5px] w-[5px] shrink-0 rounded-full" :class="statusDotClass(order.status)"></span>
                                        <span>{{ order.status_label }}</span>
                                    </span>
                                </td>

                                <!-- Kolom 5: Pembayaran -->
                                <td class="h-[67px] whitespace-nowrap px-[17px]">
                                    <div class="inline-flex items-center gap-1.5 whitespace-nowrap text-[9px] font-bold" :class="paymentTextClass(order.status)">
                                        <svg
                                            v-if="order.status === 'lunas' || order.status === 'dikirim'"
                                            class="h-[13px] w-[13px] shrink-0"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            viewBox="0 0 24 24"
                                        >
                                            <polyline points="20 6 9 17 4 12" />
                                        </svg>
                                        <svg
                                            v-else-if="order.status === 'menunggu_pembayaran'"
                                            class="h-[13px] w-[13px] shrink-0"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            viewBox="0 0 24 24"
                                        >
                                            <circle cx="12" cy="12" r="9" />
                                            <polyline points="12 7 12 12 15 14" />
                                        </svg>
                                        <svg
                                            v-else
                                            class="h-[13px] w-[13px] shrink-0"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            viewBox="0 0 24 24"
                                        >
                                            <circle cx="12" cy="12" r="9" />
                                            <line x1="15" y1="9" x2="9" y2="15" />
                                            <line x1="9" y1="9" x2="15" y2="15" />
                                        </svg>
                                        <span>{{ order.payment_label }}</span>
                                    </div>
                                </td>

                                <!-- Kolom 6: Aksi (Lihat Detail + Tandai Dikirim untuk Lunas) -->
                                <td class="h-[67px] whitespace-nowrap px-[17px]">
                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openDetailModal(order)"
                                            class="inline-flex h-[37px] items-center gap-1.5 whitespace-nowrap rounded-full border border-[#E4E0D8] bg-white px-[11px] text-[9px] font-extrabold text-[#0F2F33] transition hover:border-[#0F2F33] hover:bg-[#FAF9F7] active:scale-95"
                                        >
                                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            <span>Lihat Detail</span>
                                        </button>

                                        <button
                                            v-if="order.status === 'lunas'"
                                            type="button"
                                            @click="openShipConfirmModal(order)"
                                            class="inline-flex h-[37px] items-center gap-1.5 whitespace-nowrap rounded-full bg-[#C2410C] px-3 text-[9px] font-extrabold text-white shadow-xs transition hover:bg-[#a83709] active:scale-95"
                                        >
                                            <span>Tandai Dikirim</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State (AC 6) -->
                            <tr v-if="displayedOrders.length === 0" class="border-t border-[#E4E0D8]">
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F6F4F0] text-[#738587]">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                <rect x="1" y="3" width="15" height="13" rx="1" />
                                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                                                <circle cx="5.5" cy="18.5" r="2.5" />
                                                <circle cx="18.5" cy="18.5" r="2.5" />
                                            </svg>
                                        </div>
                                        <p class="mt-3 text-[12px] font-extrabold text-[#14282B]">
                                            Daftar pesanan masih kosong
                                        </p>
                                        <p class="mt-1 text-[10px] leading-relaxed text-[#4A5F62]">
                                            {{ emptyStateDescription }}
                                        </p>
                                        <button
                                            v-if="previewEmpty || hasActiveFilter"
                                            type="button"
                                            @click="resetFilters"
                                            class="mt-4 inline-flex h-9 items-center rounded-full border border-[#0F2F33] px-4 text-[10px] font-bold text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white"
                                        >
                                            Tampilkan Semua Pesanan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- 4. Footer Card sesuai Mockup -->
                <div class="flex h-[59px] items-center justify-between border-t border-[#E4E0D8] px-[21px]">
                    <span class="text-[9px] font-normal leading-[14px] text-[#4A5F62]">
                        Menampilkan {{ displayedOrders.length }} dari {{ counts.all }} pesanan
                    </span>

                    <button
                        type="button"
                        @click="previewEmpty = !previewEmpty"
                        class="flex h-10 items-center justify-center text-[9px] font-normal leading-3 text-[#849294] underline transition hover:text-[#4A5F62]"
                    >
                        {{ previewEmpty ? 'Kembali ke daftar pesanan' : 'Pratinjau state kosong' }}
                    </button>
                </div>
            </section>
        </div>

        <!-- ═══════════════════════════════════════════════════ -->
        <!-- MODAL: Detail Pesanan (AC 4)                        -->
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
                v-if="isDetailModalOpen && selectedOrder"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm"
                @click.self="closeDetailModal"
            >
                <div class="max-h-[90vh] w-full max-w-[680px] overflow-y-auto rounded-[20px] border border-[#E4E0D8] bg-white shadow-2xl">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between border-b border-[#E4E0D8] bg-[#FBFAF8] px-6 py-4">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h3 class="text-[15px] font-extrabold text-[#14282B]">
                                    Detail Pesanan {{ selectedOrder.order_code }}
                                </h3>
                                <span
                                    class="inline-flex h-[24px] items-center gap-1.5 rounded-full px-2.5 text-[8px] font-extrabold"
                                    :class="statusBadgeClass(selectedOrder.status)"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(selectedOrder.status)"></span>
                                    <span>{{ selectedOrder.status_label }}</span>
                                </span>
                            </div>
                            <p class="mt-0.5 text-[10px] text-[#4A5F62]">
                                Transaksi pada {{ selectedOrder.created_at_formatted }}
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
                        <!-- Info Customer & Alamat Pengiriman -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] p-4">
                                <span class="text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                    Informasi Customer
                                </span>
                                <p class="mt-1.5 text-[12px] font-extrabold text-[#14282B]">
                                    {{ selectedOrder.customer_name }}
                                </p>
                                <p class="text-[10px] text-[#4A5F62]">
                                    {{ selectedOrder.customer_email }}
                                </p>
                                <div class="mt-3 border-t border-[#E4E0D8] pt-2.5 text-[10px] text-[#4A5F62]">
                                    <div>
                                        <span class="font-bold text-[#14282B]">Pembayaran:</span>
                                        {{ selectedOrder.payment_label }}
                                        <span v-if="selectedOrder.payment?.payment_type"> ({{ selectedOrder.payment.payment_type }})</span>
                                    </div>
                                    <p
                                        v-if="selectedOrder.payment?.updated_at_formatted && selectedOrder.payment.updated_at_formatted !== '-'"
                                        class="mt-1 text-[9px] text-[#4A5F62]"
                                    >
                                        Terverifikasi pada {{ selectedOrder.payment.updated_at_formatted }}
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] p-4">
                                <span class="text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                    Alamat Pengiriman Lengkap
                                </span>
                                <p class="mt-1.5 text-[11px] font-semibold leading-relaxed text-[#14282B]">
                                    {{ selectedOrder.shipping_address }}
                                </p>
                            </div>
                        </div>

                        <!-- Rincian Produk Ikan -->
                        <div>
                            <h4 class="mb-2.5 text-[10px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                Rincian Produk Ikan
                            </h4>
                            <div class="overflow-hidden rounded-xl border border-[#E4E0D8]">
                                <table class="w-full text-left">
                                    <thead>
                                        <tr class="bg-[#F3F2EE] text-[8px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                            <th class="px-4 py-3">Spesies Ikan</th>
                                            <th class="px-4 py-3 text-right">Berat (Kg)</th>
                                            <th class="px-4 py-3 text-right">Harga / Kg</th>
                                            <th class="px-4 py-3 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#E4E0D8]">
                                        <tr v-for="item in selectedOrder.items" :key="item.order_item_id">
                                            <td class="px-4 py-3 text-[11px] font-bold text-[#14282B]">
                                                <div class="flex items-center gap-2.5">
                                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#E4EDED] text-[8px] font-extrabold text-[#0F2F33]">
                                                        {{ item.initials }}
                                                    </span>
                                                    <span>{{ item.species_name }}</span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-right text-[10px] font-semibold text-[#4A5F62]">
                                                {{ item.quantity_formatted }}
                                            </td>
                                            <td class="px-4 py-3 text-right text-[10px] font-semibold text-[#4A5F62]">
                                                {{ item.price_per_kg_formatted }}
                                            </td>
                                            <td class="px-4 py-3 text-right text-[11px] font-extrabold text-[#14282B]">
                                                {{ item.subtotal_formatted }}
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr v-if="selectedOrder.shipping_fee > 0" class="border-t border-[#E4E0D8] bg-[#FBFAF8]">
                                            <td colspan="3" class="px-4 py-2.5 text-right text-[10px] font-semibold text-[#4A5F62]">
                                                Subtotal Produk
                                            </td>
                                            <td class="px-4 py-2.5 text-right text-[11px] font-bold text-[#14282B]">
                                                {{ selectedOrder.subtotal_produk_formatted }}
                                            </td>
                                        </tr>
                                        <tr v-if="selectedOrder.shipping_fee > 0" class="bg-[#FBFAF8]">
                                            <td colspan="3" class="px-4 py-2 text-right text-[10px] font-semibold text-[#4A5F62]">
                                                Biaya Pengiriman
                                            </td>
                                            <td class="px-4 py-2 text-right text-[11px] font-bold text-[#14282B]">
                                                {{ selectedOrder.shipping_fee_formatted }}
                                            </td>
                                        </tr>
                                        <tr class="border-t border-[#E4E0D8] bg-[#FBFAF8]">
                                            <td colspan="3" class="px-4 py-3.5 text-right text-[11px] font-extrabold text-[#14282B]">
                                                Total Pembayaran
                                            </td>
                                            <td class="px-4 py-3.5 text-right text-[14px] font-extrabold text-[#C2410C]">
                                                {{ selectedOrder.total_formatted }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="flex items-center justify-end gap-2.5 border-t border-[#E4E0D8] bg-[#FBFAF8] px-6 py-4">
                        <button
                            type="button"
                            @click="closeDetailModal"
                            class="h-[40px] rounded-xl border border-[#E4E0D8] bg-white px-5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-gray-50"
                        >
                            Tutup
                        </button>
                        <button
                            v-if="selectedOrder.status === 'lunas'"
                            type="button"
                            @click="openShipConfirmModal(selectedOrder)"
                            class="h-[40px] rounded-xl bg-[#C2410C] px-5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-[#a83709]"
                        >
                            Tandai Dikirim
                        </button>
                    </div>
                </div>
            </div>
        </transition>

        <!-- ═══════════════════════════════════════════════════ -->
        <!-- MODAL: Konfirmasi Tandai Dikirim (AC 5)             -->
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
                v-if="isShipConfirmOpen && orderToShip"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-black/45 p-4 backdrop-blur-sm"
                @click.self="closeShipConfirmModal"
            >
                <div class="w-full max-w-[420px] overflow-hidden rounded-[20px] border border-[#E4E0D8] bg-white p-6 shadow-2xl">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#FAE6DD] text-[#C2410C]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="1" y="3" width="15" height="13" rx="1" />
                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                                <circle cx="5.5" cy="18.5" r="2.5" />
                                <circle cx="18.5" cy="18.5" r="2.5" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-[14px] font-extrabold text-[#14282B]">
                                Konfirmasi Pengiriman Pesanan
                            </h3>
                            <p class="mt-1 text-[11px] leading-relaxed text-[#4A5F62]">
                                Apakah Anda yakin ingin mengubah status pesanan
                                <strong class="text-[#14282B]">{{ orderToShip.order_code }}</strong>
                                milik <strong class="text-[#14282B]">{{ orderToShip.customer_name }}</strong>
                                menjadi <strong class="text-[#1E3A5F]">Dikirim</strong>? Status akan langsung terlihat oleh Customer.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="closeShipConfirmModal"
                            :disabled="isUpdatingShipping"
                            class="h-[38px] rounded-xl border border-[#E4E0D8] bg-white px-4 text-[11px] font-bold text-[#4A5F62] transition hover:bg-gray-50 disabled:opacity-50"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="confirmMarkAsShipped"
                            :disabled="isUpdatingShipping"
                            class="h-[38px] rounded-xl bg-[#C2410C] px-4 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-[#a83709] disabled:opacity-50"
                        >
                            {{ isUpdatingShipping ? 'Memproses...' : 'Ya, Tandai Dikirim' }}
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </AdminLayout>
</template>
