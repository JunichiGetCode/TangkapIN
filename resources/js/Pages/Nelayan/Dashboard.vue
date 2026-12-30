<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import NelayanLayout from '@/Layouts/NelayanLayout.vue';

const props = defineProps({
    period: {
        type: String,
        default: 'mingguan',
    },
    summary: {
        type: Object,
        default: () => ({}),
    },
    payoutSummary: {
        type: Object,
        default: () => ({
            available_balance: 0,
            available_balance_formatted: 'Rp 0',
            pending_amount: 0,
            pending_amount_formatted: 'Rp 0',
            pending_count: 0,
            approved_amount: 0,
            approved_amount_formatted: 'Rp 0',
            latest_update: null,
        }),
    },
abundanceTrend: {
    type: Object,
    default: () => ({
        speciesList: [],
        bars: [],
        yMax: 40,
        yTicks: [40, 30, 20, 10, 0],
        hasData: false,
        emptyMessage: 'Belum ada data tangkapan untuk periode ini.',
    }),
},
    rincianPendapatan: {
        type: Array,
        default: () => [],
    },
    totalPendapatanPeriodeFormatted: {
        type: String,
        default: 'Rp0',
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || { name: 'Pak Samidi' });
const notifications = computed(() => page.props.notifications || { count: 0, items: [] });
const showNotifications = ref(false);
const notificationRef = ref(null);
let statusPollTimer = null;

const handleOutsideClick = (event) => {
    if (showNotifications.value && notificationRef.value && !notificationRef.value.contains(event.target)) {
        showNotifications.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);
    statusPollTimer = setInterval(() => {
        if (document.visibilityState === 'visible') {
            router.reload({
                only: ['payoutSummary', 'notifications'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 15000);
});

onUnmounted(() => {
    document.removeEventListener('click', handleOutsideClick);
    clearInterval(statusPollTimer);
});

const periods = [
    { key: 'harian', label: 'Harian' },
    { key: 'mingguan', label: 'Mingguan' },
    { key: 'bulanan', label: 'Bulanan' },
    { key: 'tahunan', label: 'Tahunan' },
];

const changePeriod = (newPeriod) => {
    router.get(
        route('nelayan.dashboard'),
        { period: newPeriod },
        { preserveState: true, preserveScroll: true }
    );
};

// Hover tooltip state for chart bars
const hoveredBar = ref(null);
const setHoveredBar = (bar, sp) => {
    hoveredBar.value = {
        label: bar.label,
        name: sp.name,
        weight: sp.weight,
        color: sp.color,
    };
};
const clearHoveredBar = () => {
    hoveredBar.value = null;
};
</script>

<template>
    <Head title="Beranda Nelayan - TangkapIN" />

    <NelayanLayout activeMenu="beranda">
        <div class="min-h-screen bg-[#F6F4F0] p-6 sm:p-9 lg:p-10 font-sans">
            <!-- Header Section (Matching Figma Mockup) -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-[#E4E0D8] pb-6">
                <div>
                    <span class="text-[9px] font-extrabold tracking-[1.2px] text-[#C2410C] uppercase">
                        SELAMAT DATANG KEMBALI
                    </span>
                    <h1 class="mt-1 text-[26px] sm:text-[28px] font-extrabold tracking-[-0.6px] text-[#14282B]">
                        Halo, {{ user.name }}
                    </h1>
                    <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                        Berikut ringkasan hasil tangkapan dan pendapatan Anda.
                    </p>
                </div>

                <!-- Notification Bell Button & Dropdown (US-35 AC 6) -->
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('nelayan.penarikan.index')"
                        class="inline-flex items-center gap-2 rounded-full bg-[#C2410C] px-4 py-2.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-[#A93809]"
                    >
                        <span>Tarik Saldo</span>
                    </Link>

                    <div ref="notificationRef" class="relative">
                        <button
                            type="button"
                            aria-label="Lihat notifikasi"
                            @click="showNotifications = !showNotifications"
                            class="relative flex h-[44px] w-[44px] items-center justify-center rounded-full border border-[#E4E0D8] bg-white text-[#4A5F62] shadow-sm transition hover:bg-gray-50 focus:outline-none"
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
                                    Status Pencairan Saldo
                                </span>
                                <span class="rounded-full bg-[#FAE4DA] px-2 py-0.5 text-[9px] font-extrabold text-[#C2410C]">
                                    {{ notifications.items.length }} Riwayat
                                </span>
                            </div>
                            <div class="max-h-64 divide-y divide-[#F3F2EE] overflow-y-auto">
                                <Link
                                    v-for="item in notifications.items"
                                    :key="item.id"
                                    :href="route('nelayan.penarikan.index')"
                                    @click="showNotifications = false"
                                    class="block px-4 py-3 transition hover:bg-[#FAF9F7]"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-[11px] font-bold text-[#14282B]">{{ item.title }}</p>
                                        <span
                                            class="shrink-0 rounded-full px-2 py-0.5 text-[8px] font-extrabold"
                                            :class="
                                                item.status === 'disetujui'
                                                    ? 'bg-[#D3F0DC] text-[#14532D]'
                                                    : item.status === 'ditolak'
                                                        ? 'bg-[#FBE8E4] text-[#A33B2C]'
                                                        : 'bg-[#FFF2D6] text-[#8A6118]'
                                            "
                                        >
                                            {{ item.status_label }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-[10px] text-[#4A5F62]">{{ item.subtitle }}</p>
                                </Link>
                                <div
                                    v-if="notifications.items.length === 0"
                                    class="px-4 py-6 text-center text-[11px] text-[#4A5F62]"
                                >
                                    Belum ada notifikasi pencairan dana.
                                </div>
                            </div>
                            <Link
                                :href="route('nelayan.penarikan.index')"
                                @click="showNotifications = false"
                                class="block border-t border-[#E4E0D8] bg-[#FBFAF8] px-4 py-2.5 text-center text-[10px] font-extrabold text-[#C2410C] hover:bg-[#F6F4F0]"
                            >
                                Buka Halaman Penarikan Saldo
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Summary Cards (2 Grid Columns) -->
            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Card 1: Total Pendapatan Bulan Ini -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)] flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <div class="flex h-[40px] w-[40px] items-center justify-center rounded-[12px] bg-[#FAE4DA] text-[#C2410C]">
                            <!-- Wallet / Cash Icon -->
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <span class="flex items-center gap-1.5 rounded-full bg-[#D3F0DC] px-2.5 py-1 text-[9px] font-extrabold text-[#14532D]">
                            <svg class="h-3 w-3 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Lunas
                        </span>
                    </div>

                    <div class="mt-4">
                        <span class="text-[10px] font-bold text-[#4A5F62]">
                            Total Pendapatan Bulan Ini
                        </span>
                        <div class="mt-1 text-[26px] font-extrabold tracking-tight text-[#14282B]">
                            {{ summary.totalPendapatanFormatted }}
                        </div>
                        <p class="mt-1 text-[10px] font-semibold text-[#4A5F62]">
                            Dari {{ summary.tangkapanTerjualCount }} tangkapan terjual
                        </p>
                    </div>
                </div>

                <!-- Card 2: Total Tangkapan -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)] flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <div class="flex h-[40px] w-[40px] items-center justify-center rounded-[12px] bg-[#DCE9E9] text-[#0F2F33]">
                            <!-- Fish / Scale Icon -->
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                            </svg>
                        </div>
                        <span class="text-[9px] font-bold text-[#4A5F62] bg-[#F6F4F0] px-2.5 py-1 rounded-md">
                            {{ summary.bulanNama }}
                        </span>
                    </div>

                    <div class="mt-4">
                        <span class="text-[10px] font-bold text-[#4A5F62]">
                            Total Tangkapan
                        </span>
                        <div class="mt-1 text-[26px] font-extrabold tracking-tight text-[#14282B]">
                            {{ summary.totalTangkapanFormatted }}
                        </div>
                        <p class="mt-1 flex items-center gap-1 text-[10px] font-bold text-[#14532D]">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                            <span>Naik {{ summary.persentaseKenaikan }}% dari bulan lalu</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Real-time Payout Balance & Status Strip (US-35 AC 6) -->
            <div class="mt-5 flex flex-col justify-between gap-4 rounded-[18px] border border-[#E4E0D8] bg-white p-4 shadow-[0px_3px_12px_rgba(38,57,59,0.03)] md:flex-row md:items-center">
                <div class="flex flex-wrap items-center gap-6">
                    <div>
                        <span class="text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                            Saldo Aktif Siap Tarik
                        </span>
                        <p class="mt-0.5 text-[18px] font-extrabold text-[#0F2F33]">
                            {{ payoutSummary.available_balance_formatted }}
                        </p>
                    </div>
                    <div class="h-8 w-[1px] bg-[#E4E0D8] hidden sm:block"></div>
                    <div>
                        <span class="text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                            Saldo Tertahan
                        </span>
                        <p class="mt-0.5 text-[15px] font-extrabold text-[#8A6118]">
                            {{ payoutSummary.pending_amount_formatted }}
                            <span v-if="payoutSummary.pending_count > 0" class="text-[10px] font-semibold">
                                ({{ payoutSummary.pending_count }} pengajuan)
                            </span>
                        </p>
                    </div>
                    <div v-if="payoutSummary.latest_update" class="h-8 w-[1px] bg-[#E4E0D8] hidden md:block"></div>
                    <div v-if="payoutSummary.latest_update" class="max-w-md">
                        <span class="text-[9px] font-extrabold uppercase tracking-wider text-[#4A5F62]">
                            Status Pencairan Terakhir ({{ payoutSummary.latest_update.display_code }})
                        </span>
                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px]">
                            <span
                                class="rounded-full px-2 py-0.5 text-[9px] font-extrabold"
                                :class="
                                    payoutSummary.latest_update.status === 'disetujui'
                                        ? 'bg-[#D3F0DC] text-[#14532D]'
                                        : payoutSummary.latest_update.status === 'ditolak'
                                            ? 'bg-[#FBE8E4] text-[#A33B2C]'
                                            : 'bg-[#FFF2D6] text-[#8A6118]'
                                "
                            >
                                {{ payoutSummary.latest_update.status_label }}
                            </span>
                            <span class="font-bold text-[#14282B]">
                                {{ payoutSummary.latest_update.amount_formatted }}
                            </span>
                            <span v-if="payoutSummary.latest_update.processed_at_formatted" class="text-[10px] text-[#4A5F62]">
                                • Diproses {{ payoutSummary.latest_update.processor_name || 'Admin' }} ({{ payoutSummary.latest_update.processed_at_formatted }})
                            </span>
                        </div>
                    </div>
                </div>

                <Link
                    :href="route('nelayan.penarikan.index')"
                    class="inline-flex shrink-0 items-center justify-center rounded-xl border border-[#0F2F33] px-4 py-2 text-[11px] font-extrabold text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white"
                >
                    Kelola Penarikan
                </Link>
            </div>

            <!-- Filter Periode Bar (Matching Figma Mockup) -->
            <div class="mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <span class="text-[11px] font-bold text-[#4A5F62]">
                    Tampilkan data berdasarkan:
                </span>
                <div class="inline-flex rounded-[13px] border border-[#E4E0D8] bg-white p-1 shadow-sm">
                    <button
                        v-for="p in periods"
                        :key="p.key"
                        type="button"
                        @click="changePeriod(p.key)"
                        :class="[
                            'px-4 py-1.5 rounded-[9px] text-[10px] font-extrabold transition-all duration-150',
                            period === p.key
                                ? 'bg-[#C2410C] text-white shadow-[0px_3px_8px_rgba(194,65,12,0.18)]'
                                : 'text-[#4A5F62] hover:text-[#14282B] hover:bg-gray-50'
                        ]"
                    >
                        {{ p.label }}
                    </button>
                </div>
            </div>

            <!-- Main Interactive Section: Abundance Trend Chart (US-23) + Income Details -->
            <div class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- LEFT: US-23 Abundance Chart (Tren Kelimpahan Ikan) - 7 cols -->
                <div class="lg:col-span-7 rounded-[18px] border border-[#E4E0D8] bg-white p-5 sm:p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.03)] flex flex-col justify-between">
                    <div>
                        <!-- Chart Header -->
                        <div class="flex items-start justify-between">
                            <div>
                                <h2 class="text-[17px] font-extrabold tracking-[-0.2px] text-[#14282B]">
                                    Tren Kelimpahan Ikan
                                </h2>
                                <p class="text-[10px] font-medium text-[#4A5F62]">
                                    Berat tangkapan per spesies dalam Kg (Data milik Anda sendiri).
                                </p>
                            </div>
                            <span class="rounded-[7px] bg-[#F6F4F0] px-2.5 py-1 text-[9px] font-extrabold text-[#4A5F62]">
                                Kg
                            </span>
                        </div>


<!-- Pesan jika data periode kosong -->
<div
    v-if="abundanceTrend.hasData === false"
    class="mt-5 flex min-h-[260px] items-center justify-center rounded-xl border border-dashed border-[#E4E0D8] bg-[#F6F4F0] px-5 text-center"
>
    <div>
        <p class="text-[13px] font-bold text-[#14282B]">
            Belum Ada Data Tangkapan
        </p>
        <p class="mt-2 text-[11px] font-medium text-[#78989B]">
            {{ abundanceTrend.emptyMessage }}
        </p>
    </div>
</div>

<!-- Grafik jika data tersedia -->
<div v-else>
    <!-- Dynamic Species Legend -->
    <div class="mt-4 flex flex-wrap items-center gap-4 border-b border-[#E4E0D8] pb-3">
        <div
            v-for="sp in abundanceTrend.speciesList"
            :key="sp.id"
            class="flex items-center gap-1.5 text-[10px] font-bold text-[#4A5F62]"
        >
            <span class="h-2.5 w-2.5 rounded-[2px]" :style="{ backgroundColor: sp.color }"></span>
            <span>{{ sp.name }}</span>
        </div>
    </div>

    <!-- Interactive Tooltip Banner -->
    <div class="h-5 mt-2 flex items-center text-[10px]">
        <span v-if="hoveredBar" class="font-bold flex items-center gap-1 text-[#14282B]">
            <span class="h-2 w-2 rounded-full inline-block" :style="{ backgroundColor: hoveredBar.color }"></span>
            {{ hoveredBar.name }} ({{ hoveredBar.label }}):
            <strong class="text-[#C2410C]">{{ hoveredBar.weight }} Kg</strong>
        </span>
        <span v-else class="text-[#8B9899] text-[9px]">
            Arahkan kursor pada balok grafik untuk melihat rincian berat tangkapan.
        </span>
    </div>

    <!-- Grouped Bar Chart Visual Canvas -->
    <div class="relative mt-2 flex h-[230px] w-full items-end pb-7 pt-4">
        <!-- Y-Axis Ticks & Gridlines -->
        <div class="absolute inset-x-0 inset-y-0 flex flex-col justify-between pointer-events-none pb-7">
            <div
                v-for="(tick, idx) in abundanceTrend.yTicks"
                :key="idx"
                class="flex items-center w-full"
            >
                <span class="w-6 text-right text-[9px] font-medium text-[#8B9899] pr-2 shrink-0">
                    {{ tick }}
                </span>
                <div class="h-[1px] w-full border-t border-dashed border-[#E4E0D8]"></div>
            </div>
        </div>

        <!-- Bar Columns (X-Axis) -->
        <div class="relative z-10 flex h-full w-full items-end justify-around pl-8">
            <div
                v-for="bar in abundanceTrend.bars"
                :key="bar.label"
                class="group flex flex-col items-center h-full justify-end"
            >
                <div class="flex items-end gap-1 px-1 h-[190px]">
                    <div
                        v-for="sp in bar.species"
                        :key="sp.species_id"
                        class="w-2.5 sm:w-3 rounded-t-[3px] transition-all duration-200 hover:brightness-110 cursor-pointer"
                        :style="{
                            height: `${sp.weight > 0 ? Math.max(4, (sp.weight / abundanceTrend.yMax) * 100) : 0}%`,
                            backgroundColor: sp.color
                        }"
                        @mouseenter="setHoveredBar(bar, sp)"
                        @mouseleave="clearHoveredBar"
                    ></div>
                </div>

                <span class="mt-2 text-[9px] font-bold text-[#4A5F62] group-hover:text-[#14282B]">
                    {{ bar.label }}
                </span>
            </div>
        </div>
    </div>
</div>
                    </div>

                    <!-- Read-Only Notice (US-23 AC 3) -->
                    <div class="mt-3 pt-3 border-t border-[#E4E0D8]/60 text-center text-[9px] text-[#899697]">
                        Grafik diperbarui secara otomatis dari pencatatan posko. Mode baca saja (Read-only).
                    </div>
                </div>

                <!-- RIGHT: Income Details (Rincian Pendapatan dari Tangkapan Terjual) - 5 cols -->
                <div class="lg:col-span-5 rounded-[18px] border border-[#E4E0D8] bg-white p-5 sm:p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.03)] flex flex-col justify-between">
                    <div>
                        <!-- Header -->
                        <div class="flex items-start justify-between">
                            <div>
                                <h2 class="text-[16px] font-extrabold tracking-[-0.2px] text-[#14282B]">
                                    Rincian Pendapatan
                                </h2>
                                <p class="text-[10px] font-medium text-[#4A5F62]">
                                    Tangkapan terjual yang pembayarannya telah diproses.
                                </p>
                            </div>
                            <span class="rounded-full bg-[#D3F0DC] px-2.5 py-1 text-[9px] font-extrabold text-[#14532D]">
                                Semua Lunas
                            </span>
                        </div>

                        <!-- Item List (Matching Figma Mockup) -->
                        <div v-if="rincianPendapatan.length === 0" class="py-8 text-center text-[11px] font-medium text-[#78989B]">
                            Belum ada rincian hasil penjualan tangkapan yang diproses.
                        </div>
                        <div v-else class="mt-4 divide-y divide-[#E4E0D8]">
                            <div
                                v-for="(item, idx) in rincianPendapatan"
                                :key="idx"
                                class="flex items-center justify-between py-3.5 hover:bg-gray-50/70 transition px-1 rounded-lg"
                            >
                                <div class="flex items-center gap-3">
                                    <!-- Initials Avatar Box (#E4EDED, #0F2F33) -->
                                    <div class="flex h-[36px] w-[36px] shrink-0 items-center justify-center rounded-[10px] bg-[#E4EDED] text-[10px] font-extrabold text-[#0F2F33]">
                                        {{ item.initials }}
                                    </div>
                                    <div>
                                        <h4 class="text-[12px] font-bold text-[#14282B]">
                                            {{ item.species_name }}
                                        </h4>
                                        <p class="text-[10px] text-[#4A5F62]">
                                            {{ item.date_formatted }}
                                        </p>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <div class="text-[10px] font-medium text-[#4A5F62]">
                                        Berat: <strong class="text-[#14282B] font-bold">{{ item.weight_formatted }}</strong>
                                    </div>
                                    <div class="text-[12px] font-extrabold text-[#14282B]">
                                        {{ item.pendapatan_formatted }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Total Pendapatan Box Bottom -->
                    <div class="mt-4 rounded-[11px] bg-[#F6F4F0] p-3 flex items-center justify-between">
                        <span class="text-[11px] font-medium text-[#4A5F62]">
                            Total pendapatan periode ini:
                        </span>
                        <span class="text-[14px] font-extrabold text-[#C2410C]">
                            {{ totalPendapatanPeriodeFormatted }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </NelayanLayout>
</template>
