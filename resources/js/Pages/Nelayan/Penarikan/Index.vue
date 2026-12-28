<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import NelayanLayout from '@/Layouts/NelayanLayout.vue';

const props = defineProps({
    balance: {
        type: Object,
        default: () => ({
            total_earnings: 0,
            total_earnings_formatted: 'Rp 0',
            pending_amount: 0,
            pending_amount_formatted: 'Rp 0',
            pending_count: 0,
            approved_amount: 0,
            approved_amount_formatted: 'Rp 0',
            available_balance: 0,
            available_balance_formatted: 'Rp 0',
            min_payout_amount: 50000,
            min_payout_amount_formatted: 'Rp 50.000',
        }),
    },
    payouts: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            from: 0,
            to: 0,
            total: 0,
            prev_page_url: null,
            next_page_url: null,
        }),
    },
    counts: {
        type: Object,
        default: () => ({
            all: 0,
            menunggu: 0,
            disetujui: 0,
            ditolak: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            status: 'all',
        }),
    },
    latestProcessed: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || { name: 'Nelayan' });
const notifications = computed(() => page.props.notifications || { count: 0, items: [] });
const showNotifications = ref(false);
const notificationRef = ref(null);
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
            }, 5000);
        }
    },
    { immediate: true }
);

const bankProviders = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga'];
const ewalletProviders = ['DANA', 'GoPay', 'OVO', 'ShopeePay', 'LinkAja'];

const form = useForm({
    amount: '',
    payout_method: 'bank_transfer',
    provider_name: 'BCA',
    account_number: '',
    account_holder_name: user.value?.name || '',
    nelayan_notes: '',
});

const providerOptions = computed(() =>
    form.payout_method === 'e_wallet' ? ewalletProviders : bankProviders
);

const switchMethod = (method) => {
    form.payout_method = method;
    form.provider_name = method === 'e_wallet' ? ewalletProviders[0] : bankProviders[0];
};

const canWithdraw = computed(
    () => Number(props.balance.available_balance || 0) >= Number(props.balance.min_payout_amount || 50000)
);

const numericAmount = computed(() => {
    const parsed = Number(form.amount);
    return Number.isFinite(parsed) ? parsed : 0;
});

const amountClientWarning = computed(() => {
    if (form.amount === '' || form.amount === null) return '';
    if (numericAmount.value < Number(props.balance.min_payout_amount || 50000)) {
        return `Nominal minimal penarikan adalah ${props.balance.min_payout_amount_formatted}.`;
    }
    if (numericAmount.value > Number(props.balance.available_balance || 0)) {
        return `Nominal melebihi saldo aktif tersedia (${props.balance.available_balance_formatted}).`;
    }
    return '';
});

const quickAmounts = [50000, 100000, 250000, 500000];

const pickQuickAmount = (val) => {
    const maxVal = Math.floor(Number(props.balance.available_balance || 0));
    if (maxVal < val) return;
    form.amount = String(val);
};

const fillMaxAmount = () => {
    const maxVal = Math.floor(Number(props.balance.available_balance || 0));
    if (maxVal > 0) {
        form.amount = String(maxVal);
    }
};

const submitPayoutRequest = () => {
    form.post(route('nelayan.penarikan.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('amount', 'account_number', 'nelayan_notes');
        },
    });
};

// Filter riwayat
const currentStatus = ref(props.filters.status || 'all');
watch(
    () => props.filters?.status,
    (val) => {
        currentStatus.value = val || 'all';
    }
);

const statusTabs = [
    { key: 'all', label: 'Semua' },
    { key: 'menunggu', label: 'Menunggu' },
    { key: 'disetujui', label: 'Disetujui/Dicairkan' },
    { key: 'ditolak', label: 'Ditolak' },
];

const selectStatus = (status) => {
    currentStatus.value = status;
    router.get(
        route('nelayan.penarikan.index'),
        { status: status !== 'all' ? status : undefined },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

// Modal Detail Pengajuan
const selectedDetail = ref(null);
const openDetailModal = (item) => {
    selectedDetail.value = item;
};
const closeDetailModal = () => {
    selectedDetail.value = null;
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'menunggu':
            return 'bg-[#FFF2D6] text-[#8A6118]';
        case 'disetujui':
            return 'bg-[#D3F0DC] text-[#14532D]';
        case 'ditolak':
            return 'bg-[#FBE8E4] text-[#A33B2C]';
        default:
            return 'bg-[#F3F2EE] text-[#4A5F62]';
    }
};

const formatRupiah = (val) => {
    const num = Number(val || 0);
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
};

// Real-time polling (AC 6) agar perubahan status dari Admin langsung tampil
let pollInterval = null;
const handleOutsideClick = (event) => {
    if (showNotifications.value && notificationRef.value && !notificationRef.value.contains(event.target)) {
        showNotifications.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);
    pollInterval = setInterval(() => {
        if (document.visibilityState === 'visible') {
            router.reload({
                only: ['balance', 'payouts', 'counts', 'latestProcessed', 'notifications'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 10000);
});

onUnmounted(() => {
    document.removeEventListener('click', handleOutsideClick);
    clearInterval(pollInterval);
});

// Sinkronkan modal detail jika sedang dibuka ketika status berubah
watch(
    () => props.payouts?.data,
    (rows) => {
        if (!selectedDetail.value || !Array.isArray(rows)) return;
        const fresh = rows.find((item) => item.payout_id === selectedDetail.value.payout_id);
        if (fresh) {
            selectedDetail.value = fresh;
        }
    }
);
</script>

<template>
    <Head title="Penarikan Saldo - TangkapIN Nelayan" />

    <NelayanLayout activeMenu="penarikan">
        <div class="min-h-screen bg-[#F6F4F0] p-6 font-sans sm:p-9 lg:p-10">
            <!-- Header -->
            <div class="flex flex-col gap-4 border-b border-[#E4E0D8] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <span class="text-[9px] font-extrabold uppercase tracking-[1.3px] text-[#C2410C]">
                        KEUANGAN NELAYAN
                    </span>
                    <h1 class="mt-1 text-[26px] font-extrabold tracking-[-0.6px] text-[#14282B] sm:text-[28px]">
                        Penarikan Saldo
                    </h1>
                    <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                        Ajukan pencairan pendapatan hasil tangkapan terjual dan pantau status pemrosesannya secara real-time.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        :href="route('nelayan.pendapatan.index')"
                        class="inline-flex h-[44px] items-center justify-center rounded-xl border border-[#E4E0D8] bg-white px-4 text-[11px] font-bold text-[#0F2F33] shadow-sm transition hover:border-[#0F2F33]"
                    >
                        Lihat Rincian Pendapatan
                    </Link>

                    <div ref="notificationRef" class="relative">
                        <button
                            type="button"
                            aria-label="Lihat notifikasi pencairan"
                            @click="showNotifications = !showNotifications"
                            class="relative flex h-[44px] w-[44px] items-center justify-center rounded-full border border-[#E4E0D8] bg-white text-[#4A5F62] shadow-sm transition hover:bg-gray-50"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span
                                v-if="notifications.count > 0"
                                class="absolute top-2.5 right-2.5 h-2 w-2 rounded-full border border-white bg-[#D23E2A]"
                            ></span>
                        </button>

                        <div
                            v-if="showNotifications"
                            class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-[#E4E0D8] bg-white shadow-xl"
                        >
                            <div class="flex items-center justify-between border-b border-[#E4E0D8] bg-[#FBFAF8] px-4 py-3">
                                <span class="text-[11px] font-extrabold text-[#14282B]">
                                    Pembaruan Pencairan
                                </span>
                                <span class="rounded-full bg-[#FAE4DA] px-2 py-0.5 text-[9px] font-extrabold text-[#C2410C]">
                                    {{ notifications.items.length }} Aktivitas
                                </span>
                            </div>
                            <div class="max-h-64 divide-y divide-[#F3F2EE] overflow-y-auto">
                                <div
                                    v-for="item in notifications.items"
                                    :key="item.id"
                                    class="px-4 py-3"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-[11px] font-bold text-[#14282B]">{{ item.title }}</p>
                                        <span
                                            class="shrink-0 rounded-full px-2 py-0.5 text-[8px] font-extrabold"
                                            :class="statusBadgeClass(item.status)"
                                        >
                                            {{ item.status_label }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-[10px] text-[#4A5F62]">{{ item.subtitle }}</p>
                                </div>
                                <div
                                    v-if="notifications.items.length === 0"
                                    class="px-4 py-6 text-center text-[11px] text-[#4A5F62]"
                                >
                                    Belum ada notifikasi pencairan saldo.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Flash Alert -->
            <div
                v-if="showFlash && (flashSuccess || flashError)"
                class="mt-5 flex items-center justify-between rounded-[14px] border px-4 py-3 text-[12px] font-semibold"
                :class="
                    flashError
                        ? 'border-[#F3C5BD] bg-[#FBE8E4] text-[#A33B2C]'
                        : 'border-[#94C5A1] bg-[#E4F5E9] text-[#14532D]'
                "
            >
                <span>{{ flashError || flashSuccess }}</span>
                <button type="button" @click="showFlash = false" class="ml-3 text-[11px] font-extrabold opacity-75 hover:opacity-100">
                    Tutup
                </button>
            </div>

            <!-- Real-time Status Update Banner (AC 6) -->
            <div
                v-if="latestProcessed"
                class="mt-5 flex flex-col justify-between gap-3 rounded-[16px] border px-5 py-4 sm:flex-row sm:items-center"
                :class="
                    latestProcessed.status === 'disetujui'
                        ? 'border-[#94C5A1] bg-[#E4F5E9] text-[#14532D]'
                        : 'border-[#F3C5BD] bg-[#FBE8E4] text-[#A33B2C]'
                "
            >
                <div>
                    <p class="text-[11px] font-extrabold">
                        {{
                            latestProcessed.status === 'disetujui'
                                ? `Pencairan ${latestProcessed.display_code} sebesar ${latestProcessed.amount_formatted} telah dicairkan`
                                : `Pengajuan ${latestProcessed.display_code} sebesar ${latestProcessed.amount_formatted} ditolak — saldo telah dikembalikan`
                        }}
                    </p>
                    <p class="mt-0.5 text-[10px] opacity-90">
                        Diproses oleh {{ latestProcessed.processor_name || 'Admin' }} pada {{ latestProcessed.processed_at_formatted }}
                        <span v-if="latestProcessed.status === 'ditolak' && latestProcessed.rejection_reason">
                            • Alasan: {{ latestProcessed.rejection_reason }}
                        </span>
                    </p>
                </div>
                <button
                    type="button"
                    @click="openDetailModal(latestProcessed)"
                    class="shrink-0 rounded-full bg-white px-4 py-2 text-[10px] font-extrabold shadow-sm transition hover:opacity-90"
                    :class="latestProcessed.status === 'disetujui' ? 'text-[#14532D]' : 'text-[#A33B2C]'"
                >
                    {{ latestProcessed.status === 'disetujui' ? 'Lihat Bukti Transfer' : 'Lihat Detail' }}
                </button>
            </div>

            <!-- 4 Balance Summary Cards -->
            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <!-- Saldo Aktif Tersedia -->
                <div class="rounded-[18px] border border-[#0F2F33]/15 bg-[#0F2F33] p-5 text-white shadow-[0px_6px_20px_rgba(15,47,51,0.14)]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#9AB1B3]">
                            Saldo Aktif Tersedia
                        </span>
                        <span class="rounded-full bg-[#C2410C] px-2.5 py-0.5 text-[9px] font-extrabold text-white">
                            Siap Tarik
                        </span>
                    </div>
                    <p class="mt-3 text-[24px] font-extrabold tracking-tight">
                        {{ balance.available_balance_formatted }}
                    </p>
                    <p class="mt-1.5 text-[10px] text-[#BFD0D1]">
                        Minimal penarikan {{ balance.min_payout_amount_formatted }}
                    </p>
                </div>

                <!-- Saldo Tertahan (Pending) -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-[#4A5F62]">Saldo Tertahan</span>
                        <span class="rounded-full bg-[#FFF2D6] px-2.5 py-0.5 text-[9px] font-extrabold text-[#8A6118]">
                            {{ balance.pending_count }} Menunggu
                        </span>
                    </div>
                    <p class="mt-3 text-[22px] font-extrabold tracking-tight text-[#14282B]">
                        {{ balance.pending_amount_formatted }}
                    </p>
                    <p class="mt-1.5 text-[10px] text-[#4A5F62]">
                        Sedang diverifikasi oleh Admin Posko
                    </p>
                </div>

                <!-- Total Dicairkan -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-[#4A5F62]">Total Dicairkan</span>
                        <span class="rounded-full bg-[#D3F0DC] px-2.5 py-0.5 text-[9px] font-extrabold text-[#14532D]">
                            Selesai
                        </span>
                    </div>
                    <p class="mt-3 text-[22px] font-extrabold tracking-tight text-[#14282B]">
                        {{ balance.approved_amount_formatted }}
                    </p>
                    <p class="mt-1.5 text-[10px] text-[#4A5F62]">
                        Akumulasi dana yang telah ditransfer
                    </p>
                </div>

                <!-- Total Pendapatan Terjual -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-[#4A5F62]">Pendapatan Terjual</span>
                        <span class="rounded-full bg-[#DCE9E9] px-2.5 py-0.5 text-[9px] font-extrabold text-[#0F2F33]">
                            Lunas
                        </span>
                    </div>
                    <p class="mt-3 text-[22px] font-extrabold tracking-tight text-[#14282B]">
                        {{ balance.total_earnings_formatted }}
                    </p>
                    <p class="mt-1.5 text-[10px] text-[#4A5F62]">
                        Dari seluruh pesanan customer yang lunas
                    </p>
                </div>
            </div>

            <!-- Main Two-Column Content: Withdrawal Form + History Table -->
            <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                <!-- LEFT: Form Pengajuan Penarikan (5 cols) -->
                <div class="xl:col-span-5">
                    <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                        <h2 class="text-[17px] font-extrabold text-[#14282B]">
                            Ajukan Penarikan Saldo
                        </h2>
                        <p class="mt-1 text-[11px] text-[#4A5F62]">
                            Saldo yang diajukan akan ditahan sementara hingga Admin mengonfirmasi transfer.
                        </p>

                        <div
                            v-if="!canWithdraw"
                            class="mt-4 rounded-xl border border-[#F2D59B] bg-[#FFF8E6] p-3.5 text-[11px] font-semibold text-[#8A6118]"
                        >
                            Saldo aktif Anda saat ini ({{ balance.available_balance_formatted }}) belum mencapai batas minimal penarikan sebesar
                            <strong>{{ balance.min_payout_amount_formatted }}</strong>.
                        </div>

                        <form @submit.prevent="submitPayoutRequest" class="mt-5 space-y-4">
                            <!-- Nominal Penarikan -->
                            <div>
                                <div class="flex items-center justify-between">
                                    <label class="text-[11px] font-bold text-[#14282B]">
                                        Nominal Penarikan (Rp)
                                    </label>
                                    <button
                                        type="button"
                                        :disabled="!canWithdraw"
                                        @click="fillMaxAmount"
                                        class="text-[10px] font-extrabold text-[#C2410C] hover:underline disabled:opacity-40"
                                    >
                                        Tarik Semua ({{ balance.available_balance_formatted }})
                                    </button>
                                </div>
                                <div class="relative mt-1.5">
                                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[12px] font-bold text-[#4A5F62]">
                                        Rp
                                    </span>
                                    <input
                                        v-model="form.amount"
                                        type="number"
                                        min="50000"
                                        step="1000"
                                        required
                                        placeholder="50000"
                                        class="h-[44px] w-full rounded-xl border border-[#E4E0D8] bg-white pl-10 pr-4 text-[13px] font-bold text-[#14282B] placeholder:font-normal placeholder:text-[#8B9899] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                    />
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <button
                                        v-for="preset in quickAmounts"
                                        :key="preset"
                                        type="button"
                                        :disabled="Number(balance.available_balance || 0) < preset"
                                        @click="pickQuickAmount(preset)"
                                        class="rounded-full border px-2.5 py-1 text-[10px] font-bold transition disabled:cursor-not-allowed disabled:opacity-35"
                                        :class="
                                            numericAmount === preset
                                                ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                                : 'border-[#E4E0D8] bg-[#FAF9F7] text-[#4A5F62] hover:border-[#0F2F33] hover:text-[#0F2F33]'
                                        "
                                    >
                                        {{ formatRupiah(preset) }}
                                    </button>
                                </div>
                                <p v-if="numericAmount > 0" class="mt-1.5 text-[10px] font-semibold text-[#4A5F62]">
                                    Nominal diajukan: <strong class="text-[#14282B]">{{ formatRupiah(numericAmount) }}</strong>
                                </p>
                                <p v-if="amountClientWarning" class="mt-1 text-[11px] font-semibold text-[#C2410C]">
                                    {{ amountClientWarning }}
                                </p>
                                <p v-if="form.errors.amount" class="mt-1 text-[11px] font-semibold text-[#A33B2C]">
                                    {{ form.errors.amount }}
                                </p>
                            </div>

                            <!-- Metode Pencairan -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#14282B]">
                                    Metode Pencairan
                                </label>
                                <div class="mt-1.5 grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        @click="switchMethod('bank_transfer')"
                                        class="rounded-xl border px-3 py-2.5 text-[11px] font-bold transition"
                                        :class="
                                            form.payout_method === 'bank_transfer'
                                                ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                                : 'border-[#E4E0D8] bg-[#FAF9F7] text-[#4A5F62] hover:border-[#0F2F33]/50'
                                        "
                                    >
                                        Transfer Bank
                                    </button>
                                    <button
                                        type="button"
                                        @click="switchMethod('e_wallet')"
                                        class="rounded-xl border px-3 py-2.5 text-[11px] font-bold transition"
                                        :class="
                                            form.payout_method === 'e_wallet'
                                                ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                                : 'border-[#E4E0D8] bg-[#FAF9F7] text-[#4A5F62] hover:border-[#0F2F33]/50'
                                        "
                                    >
                                        E-Wallet
                                    </button>
                                </div>
                                <p v-if="form.errors.payout_method" class="mt-1 text-[11px] font-semibold text-[#A33B2C]">
                                    {{ form.errors.payout_method }}
                                </p>
                            </div>

                            <!-- Bank / E-Wallet Provider -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#14282B]">
                                    {{ form.payout_method === 'e_wallet' ? 'Pilih E-Wallet' : 'Pilih Bank Tujuan' }}
                                </label>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <button
                                        v-for="provider in providerOptions"
                                        :key="provider"
                                        type="button"
                                        @click="form.provider_name = provider"
                                        class="rounded-full border px-3 py-1.5 text-[10px] font-extrabold transition"
                                        :class="
                                            form.provider_name === provider
                                                ? 'border-[#C2410C] bg-[#FAE4DA] text-[#C2410C]'
                                                : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:border-[#0F2F33]'
                                        "
                                    >
                                        {{ provider }}
                                    </button>
                                </div>
                                <input
                                    v-model="form.provider_name"
                                    type="text"
                                    required
                                    placeholder="Nama bank atau e-wallet"
                                    class="mt-2 h-[42px] w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                />
                                <p v-if="form.errors.provider_name" class="mt-1 text-[11px] font-semibold text-[#A33B2C]">
                                    {{ form.errors.provider_name }}
                                </p>
                            </div>

                            <!-- Nomor Rekening / No. HP -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#14282B]">
                                    {{ form.payout_method === 'e_wallet' ? 'Nomor HP E-Wallet' : 'Nomor Rekening' }}
                                </label>
                                <input
                                    v-model="form.account_number"
                                    type="text"
                                    required
                                    :placeholder="form.payout_method === 'e_wallet' ? 'Contoh: 081234567890' : 'Contoh: 1234567890'"
                                    class="mt-1.5 h-[42px] w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                />
                                <p v-if="form.errors.account_number" class="mt-1 text-[11px] font-semibold text-[#A33B2C]">
                                    {{ form.errors.account_number }}
                                </p>
                            </div>

                            <!-- Nama Pemilik Rekening -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#14282B]">
                                    Nama Pemilik Rekening / Akun
                                </label>
                                <input
                                    v-model="form.account_holder_name"
                                    type="text"
                                    required
                                    placeholder="Nama lengkap sesuai buku tabungan / akun"
                                    class="mt-1.5 h-[42px] w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                />
                                <p v-if="form.errors.account_holder_name" class="mt-1 text-[11px] font-semibold text-[#A33B2C]">
                                    {{ form.errors.account_holder_name }}
                                </p>
                            </div>

                            <!-- Catatan Opsional -->
                            <div>
                                <label class="block text-[11px] font-bold text-[#14282B]">
                                    Catatan (Opsional)
                                </label>
                                <textarea
                                    v-model="form.nelayan_notes"
                                    rows="2"
                                    placeholder="Tambahkan keterangan singkat untuk Admin jika diperlukan..."
                                    class="mt-1.5 w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 text-[12px] text-[#14282B] placeholder:text-[#8B9899] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing || !canWithdraw || Boolean(amountClientWarning)"
                                class="flex h-[46px] w-full items-center justify-center rounded-xl bg-[#C2410C] px-5 text-[12px] font-extrabold text-white shadow-[0px_4px_14px_rgba(194,65,12,0.24)] transition hover:bg-[#A93809] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ form.processing ? 'Mengirim Pengajuan...' : 'Ajukan Penarikan Dana' }}
                            </button>
                        </form>
                    </div>
                </div>

                <!-- RIGHT: Riwayat Penarikan Nelayan (7 cols) -->
                <div class="xl:col-span-7">
                    <div class="overflow-hidden rounded-[18px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                        <div class="border-b border-[#E4E0D8] p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 class="text-[17px] font-extrabold text-[#14282B]">
                                        Riwayat Pengajuan Penarikan
                                    </h2>
                                    <p class="text-[11px] text-[#4A5F62]">
                                        Status diperbarui otomatis saat Admin menyetujui atau menolak pencairan.
                                    </p>
                                </div>
                                <span class="rounded-full bg-[#F6F4F0] px-3 py-1 text-[10px] font-bold text-[#4A5F62]">
                                    {{ counts.all }} Total Pengajuan
                                </span>
                            </div>

                            <!-- Status Filter Pills -->
                            <div class="mt-4 flex flex-wrap gap-2">
                                <button
                                    v-for="tab in statusTabs"
                                    :key="tab.key"
                                    type="button"
                                    @click="selectStatus(tab.key)"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-[10px] font-extrabold transition"
                                    :class="
                                        currentStatus === tab.key
                                            ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                            : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:border-[#0F2F33]/50'
                                    "
                                >
                                    <span>{{ tab.label }}</span>
                                    <span
                                        class="rounded-full px-1.5 py-0.5 text-[9px]"
                                        :class="
                                            currentStatus === tab.key
                                                ? 'bg-white/20 text-white'
                                                : 'bg-[#F6F4F0] text-[#4A5F62]'
                                        "
                                    >
                                        {{ counts[tab.key] ?? 0 }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[620px] border-collapse text-left">
                                <thead>
                                    <tr class="border-b border-[#E4E0D8] bg-[#F6F4F0]">
                                        <th class="px-4 py-3.5 text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                            ID Pengajuan
                                        </th>
                                        <th class="px-4 py-3.5 text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                            Tanggal
                                        </th>
                                        <th class="px-4 py-3.5 text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                            Nominal
                                        </th>
                                        <th class="px-4 py-3.5 text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                            Rekening Tujuan
                                        </th>
                                        <th class="px-4 py-3.5 text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                            Status
                                        </th>
                                        <th class="px-4 py-3.5 text-right text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                                            Detail
                                        </th>
                                    </tr>
                                </thead>

                                <tbody v-if="payouts.data && payouts.data.length > 0" class="divide-y divide-[#ECEAE4]">
                                    <tr
                                        v-for="item in payouts.data"
                                        :key="item.payout_id"
                                        class="transition hover:bg-[#FAF9F7]"
                                    >
                                        <td class="px-4 py-3.5 text-[11px] font-extrabold text-[#14282B]">
                                            {{ item.display_code }}
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <p class="text-[11px] font-semibold text-[#14282B]">
                                                {{ item.requested_at_formatted }}
                                            </p>
                                            <p v-if="item.processed_at_formatted" class="text-[9px] text-[#4A5F62]">
                                                Diproses: {{ item.processed_at_formatted }}
                                            </p>
                                        </td>
                                        <td class="px-4 py-3.5 text-[12px] font-extrabold text-[#14282B]">
                                            {{ item.amount_formatted }}
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <p class="text-[11px] font-bold text-[#14282B]">{{ item.masked_account }}</p>
                                            <p class="text-[9px] text-[#4A5F62]">{{ item.account_holder_name }}</p>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-1 text-[9px] font-extrabold"
                                                :class="statusBadgeClass(item.status)"
                                            >
                                                {{ item.status_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right">
                                            <button
                                                type="button"
                                                @click="openDetailModal(item)"
                                                class="rounded-full border border-[#E4E0D8] bg-white px-3 py-1.5 text-[10px] font-extrabold text-[#0F2F33] transition hover:border-[#0F2F33] hover:bg-[#0F2F33] hover:text-white"
                                            >
                                                Lihat
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>

                                <tbody v-else>
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center">
                                            <p class="text-[13px] font-bold text-[#14282B]">
                                                Belum ada riwayat penarikan saldo
                                            </p>
                                            <p class="mt-1 text-[11px] text-[#4A5F62]">
                                                Pengajuan penarikan saldo Anda akan tercatat lengkap di tabel ini.
                                            </p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="payouts.total > 0"
                            class="flex items-center justify-between border-t border-[#E4E0D8] px-5 py-3.5"
                        >
                            <span class="text-[10px] font-semibold text-[#4A5F62]">
                                Menampilkan {{ payouts.from || 0 }}–{{ payouts.to || 0 }} dari {{ payouts.total }} data
                            </span>
                            <div class="flex items-center gap-2">
                                <Link
                                    v-if="payouts.prev_page_url"
                                    :href="payouts.prev_page_url"
                                    preserve-scroll
                                    preserve-state
                                    class="rounded-full border border-[#E4E0D8] bg-white px-3 py-1 text-[10px] font-bold text-[#0F2F33] hover:border-[#0F2F33]"
                                >
                                    Sebelumnya
                                </Link>
                                <Link
                                    v-if="payouts.next_page_url"
                                    :href="payouts.next_page_url"
                                    preserve-scroll
                                    preserve-state
                                    class="rounded-full border border-[#E4E0D8] bg-white px-3 py-1 text-[10px] font-bold text-[#0F2F33] hover:border-[#0F2F33]"
                                >
                                    Selanjutnya
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Detail Riwayat Penarikan Nelayan -->
        <div
            v-if="selectedDetail"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2F33]/50 p-4 backdrop-blur-[2px]"
            @click.self="closeDetailModal"
        >
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-[22px] border border-[#E4E0D8] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between border-b border-[#E4E0D8] pb-4">
                    <div>
                        <span
                            class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-extrabold"
                            :class="statusBadgeClass(selectedDetail.status)"
                        >
                            {{ selectedDetail.status_label }}
                        </span>
                        <h3 class="mt-1.5 text-[19px] font-extrabold text-[#14282B]">
                            Detail Penarikan {{ selectedDetail.display_code }}
                        </h3>
                        <p class="text-[11px] text-[#4A5F62]">
                            Diajukan {{ selectedDetail.requested_at_formatted }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeDetailModal"
                        class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E4E0D8] text-[#4A5F62] hover:bg-[#F6F4F0]"
                    >
                        ×
                    </button>
                </div>

                <div class="mt-4 space-y-3 text-[12px]">
                    <div class="flex items-center justify-between rounded-xl bg-[#F6F4F0] p-3.5">
                        <span class="font-semibold text-[#4A5F62]">Nominal Penarikan</span>
                        <span class="text-[17px] font-extrabold text-[#C2410C]">
                            {{ selectedDetail.amount_formatted }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-[#E4E0D8] p-3.5">
                        <div>
                            <p class="text-[10px] font-bold text-[#4A5F62]">Metode</p>
                            <p class="mt-0.5 font-bold text-[#14282B]">{{ selectedDetail.method_label }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-[#4A5F62]">Tujuan</p>
                            <p class="mt-0.5 font-bold text-[#14282B]">{{ selectedDetail.provider_name }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-[#4A5F62]">Nomor Rekening / Akun</p>
                            <p class="mt-0.5 font-mono font-bold text-[#14282B]">{{ selectedDetail.account_number }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-[#4A5F62]">Atas Nama</p>
                            <p class="mt-0.5 font-bold text-[#14282B]">{{ selectedDetail.account_holder_name }}</p>
                        </div>
                    </div>

                    <!-- Linimasa Status Pencairan -->
                    <div class="rounded-xl border border-[#E4E0D8] bg-[#FAF9F7] p-3.5">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                            Linimasa Status
                        </p>
                        <ol class="mt-2.5 space-y-2.5">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#0F2F33] text-[9px] font-bold text-white">1</span>
                                <div>
                                    <p class="text-[11px] font-bold text-[#14282B]">Pengajuan Diterima Sistem</p>
                                    <p class="text-[10px] text-[#4A5F62]">{{ selectedDetail.requested_at_formatted }} • Saldo ditahan sementara</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span
                                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full text-[9px] font-bold text-white"
                                    :class="
                                        selectedDetail.status === 'disetujui'
                                            ? 'bg-[#14532D]'
                                            : selectedDetail.status === 'ditolak'
                                                ? 'bg-[#A33B2C]'
                                                : 'bg-[#D99B26]'
                                    "
                                >
                                    2
                                </span>
                                <div>
                                    <p class="text-[11px] font-bold text-[#14282B]">
                                        {{
                                            selectedDetail.status === 'disetujui'
                                                ? 'Disetujui & Dicairkan oleh Admin'
                                                : selectedDetail.status === 'ditolak'
                                                    ? 'Ditolak oleh Admin — Saldo Dikembalikan'
                                                    : 'Menunggu Verifikasi Admin Posko'
                                        }}
                                    </p>
                                    <p class="text-[10px] text-[#4A5F62]">
                                        <template v-if="selectedDetail.processed_at_formatted">
                                            {{ selectedDetail.processor_name || 'Admin' }} • {{ selectedDetail.processed_at_formatted }}
                                        </template>
                                        <template v-else>
                                            Admin akan memverifikasi rekening tujuan dan mengunggah bukti transfer.
                                        </template>
                                    </p>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <div v-if="selectedDetail.processed_at_formatted && selectedDetail.admin_notes" class="rounded-xl border border-[#E4E0D8] p-3.5">
                        <p class="text-[10px] font-bold uppercase text-[#4A5F62]">Catatan Admin</p>
                        <p class="mt-1 text-[11px] text-[#14282B]">
                            {{ selectedDetail.admin_notes }}
                        </p>
                    </div>

                    <div
                        v-if="selectedDetail.status === 'ditolak' && selectedDetail.rejection_reason"
                        class="rounded-xl border border-[#F3C5BD] bg-[#FBE8E4] p-3.5 text-[#A33B2C]"
                    >
                        <p class="text-[10px] font-extrabold uppercase">Alasan Penolakan</p>
                        <p class="mt-1 text-[12px] font-semibold">{{ selectedDetail.rejection_reason }}</p>
                        <p class="mt-1 text-[10px]">Dana telah otomatis dikembalikan ke Saldo Aktif Tersedia Anda.</p>
                    </div>

                    <div v-if="selectedDetail.transfer_proof_url" class="rounded-xl border border-[#E4E0D8] p-3.5">
                        <p class="text-[10px] font-bold uppercase text-[#4A5F62]">Bukti Transfer Admin</p>
                        <img
                            v-if="selectedDetail.transfer_proof_is_image"
                            :src="selectedDetail.transfer_proof_url"
                            alt="Bukti transfer pencairan"
                            class="mt-2 max-h-60 w-full rounded-lg border border-[#E4E0D8] object-contain"
                        />
                        <div class="mt-2.5">
                            <a
                                :href="selectedDetail.transfer_proof_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center rounded-full bg-[#0F2F33] px-4 py-1.5 text-[11px] font-bold text-white hover:bg-[#16363A]"
                            >
                                Buka / Unduh Bukti Transfer
                            </a>
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex justify-end">
                    <button
                        type="button"
                        @click="closeDetailModal"
                        class="rounded-full bg-[#0F2F33] px-5 py-2 text-[11px] font-bold text-white hover:bg-[#16363A]"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </NelayanLayout>
</template>
