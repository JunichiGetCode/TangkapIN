<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import NelayanLayout from '@/Layouts/NelayanLayout.vue';

const props = defineProps({
    catches: {
        type: Object,
        default: () => ({ data: [], links: [] }),
    },
    summary: {
        type: Object,
        default: () => ({
            totalTangkapanKg: '0 Kg',
            totalPendapatan: 'Rp0',
        }),
    },
    speciesList: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            period: 'bulanan',
            search: '',
            species_id: '',
        }),
    },
});

const filterForm = reactive({
    period: props.filters.period || 'bulanan',
    search: props.filters.search || '',
    species_id: props.filters.species_id || '',
});

const periods = [
    { key: 'harian', label: 'Harian' },
    { key: 'mingguan', label: 'Mingguan' },
    { key: 'bulanan', label: 'Bulanan' },
    { key: 'tahunan', label: 'Tahunan' },
];

const applyFilters = () => {
    router.get(
        route('nelayan.riwayat-tangkapan'),
        {
            period: filterForm.period,
            search: filterForm.search || undefined,
            species_id: filterForm.species_id || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const setPeriod = (p) => {
    filterForm.period = p;
    applyFilters();
};

// Modal detail state
const selectedCatch = ref(null);
const openDetail = (item) => {
    selectedCatch.value = item;
};
const closeDetail = () => {
    selectedCatch.value = null;
};
</script>

<template>
    <Head title="Riwayat Tangkapan - TangkapIN" />

    <NelayanLayout activeMenu="riwayat">
        <div class="min-h-screen bg-[#F6F4F0] p-6 sm:p-9 lg:p-10 font-sans text-[#14282B]">
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-[#E4E0D8] pb-6">
                <div>
                    <span class="text-[9px] font-extrabold tracking-[1.3px] text-[#C2410C] uppercase">
                        DATA NELAYAN
                    </span>
                    <h1 class="mt-1 text-[26px] sm:text-[28px] font-extrabold tracking-[-1px] text-[#14282B]">
                        Riwayat Tangkapan
                    </h1>
                    <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                        Data hasil tangkapan yang dicatat dan diverifikasi oleh Admin Posko.
                    </p>
                </div>

                <!-- Notification Bell Button -->
                <button
                    type="button"
                    aria-label="Notifikasi"
                    class="relative flex h-[46px] w-[46px] items-center justify-center rounded-[13px] border border-[#E4E0D8] bg-white text-[#14282B] shadow-sm hover:bg-gray-50 transition"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span class="absolute top-2.5 right-2.5 h-2 w-2 rounded-full border-2 border-white bg-[#C2410C]"></span>
                </button>
            </div>

            <!-- Filters Bar (Period Buttons + Search + Dropdown) -->
            <div class="mt-6 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
                <!-- Period Filter (Harian, Mingguan, Bulanan, Tahunan) -->
                <div class="inline-flex rounded-[14px] bg-[#ECE9E3] p-1 shadow-sm">
                    <button
                        v-for="p in periods"
                        :key="p.key"
                        type="button"
                        @click="setPeriod(p.key)"
                        :class="[
                            'px-4 py-2 rounded-[11px] text-[11px] font-bold transition-all duration-150',
                            filterForm.period === p.key
                                ? 'bg-[#0F2F33] text-white shadow-[0px_5px_14px_rgba(15,47,51,0.16)]'
                                : 'text-[#4A5F62] hover:text-[#14282B]'
                        ]"
                    >
                        {{ p.label }}
                    </button>
                </div>

                <!-- Search Input & Dropdown -->
                <div class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto">
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-[260px]">
                        <svg class="absolute left-3.5 top-3.5 h-4 w-4 text-[#4A5F62]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            v-model="filterForm.search"
                            type="text"
                            placeholder="Cari spesies ..."
                            @keyup.enter="applyFilters"
                            class="h-[46px] w-full rounded-[12px] border border-[#E4E0D8] bg-white pl-10 pr-4 text-[12px] text-[#14282B] placeholder:text-[#78898B] focus:border-[#C2410C] focus:ring-1 focus:ring-[#C2410C] shadow-sm"
                        />
                    </div>

                    <!-- Dropdown Pilih Spesies -->
                    <select
                        v-model="filterForm.species_id"
                        @change="applyFilters"
                        class="h-[46px] w-full sm:w-[190px] rounded-[12px] border border-[#E4E0D8] bg-white px-3 text-[12px] font-bold text-[#14282B] focus:border-[#C2410C] focus:ring-1 focus:ring-[#C2410C] shadow-sm"
                    >
                        <option value="">Semua Spesies</option>
                        <option v-for="sp in speciesList" :key="sp.species_id" :value="sp.species_id">
                            {{ sp.name }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Summary Cards (2 Grid Columns) -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Card 1: Total Tangkapan -->
                <div class="flex items-center gap-4 rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-[11px] bg-[#DCE9E7] text-[#0F2F33]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-[10px] font-medium text-[#4A5F62]">
                            Total Tangkapan (Kg)
                        </span>
                        <div class="text-[20px] font-extrabold tracking-tight text-[#14282B]">
                            {{ summary.totalTangkapanKg }}
                        </div>
                    </div>
                </div>

                <!-- Card 2: Pendapatan dari yang Terjual -->
                <div class="flex items-center gap-4 rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-[11px] bg-[#F8E2D8] text-[#C2410C]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-[10px] font-medium text-[#4A5F62]">
                            Pendapatan dari yang Terjual (Rp)
                        </span>
                        <div class="text-[20px] font-extrabold tracking-tight text-[#14282B]">
                            {{ summary.totalPendapatan }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Catches Data Table (Matching Figma DesktopTable) -->
            <div class="mt-6 rounded-[20px] border border-[#E4E0D8] bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#EFEDE8] text-[9px] font-extrabold text-[#4A5F62] uppercase tracking-[0.4px]">
                                <th class="py-3.5 px-5">TANGGAL TANGKAP</th>
                                <th class="py-3.5 px-5">SPESIES</th>
                                <th class="py-3.5 px-5">BERAT (KG)</th>
                                <th class="py-3.5 px-5">STATUS</th>
                                <th class="py-3.5 px-5">PENDAPATAN (RP)</th>
                                <th class="py-3.5 px-5 text-center">DETAIL</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E4E0D8] text-[11px] font-medium text-[#14282B]">
                            <tr
                                v-for="c in catches.data"
                                :key="c.catch_id"
                                class="hover:bg-gray-50/70 transition"
                            >
                                <!-- Tanggal -->
                                <td class="py-4 px-5 whitespace-nowrap font-medium">
                                    {{ c.capture_date_formatted }}
                                </td>

                                <!-- Spesies with Badge -->
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-[32px] w-[32px] shrink-0 items-center justify-center rounded-[9px] bg-[#E3EFED] text-[#0F2F33] font-extrabold text-[9px]">
                                            {{ c.species_initials }}
                                        </div>
                                        <span class="font-bold text-[#14282B]">{{ c.species_name }}</span>
                                    </div>
                                </td>

                                <!-- Berat -->
                                <td class="py-4 px-5 whitespace-nowrap">
                                    {{ c.weight_formatted }}
                                </td>

                                <!-- Status Badge -->
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[9px] font-extrabold',
                                            c.is_sold
                                                ? 'bg-[#D3F0DC] text-[#14532D]'
                                                : 'bg-[#F6E6B8] text-[#5A4300]'
                                        ]"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="c.is_sold ? 'bg-[#14532D]' : 'bg-[#5A4300]'"
                                        ></span>
                                        {{ c.status_badge }}
                                    </span>
                                </td>

                                <!-- Pendapatan -->
                                <td class="py-4 px-5 whitespace-nowrap font-bold">
                                    {{ c.pendapatan_formatted }}
                                </td>

                                <!-- Action Detail Button -->
                                <td class="py-4 px-5 text-center">
                                    <button
                                        type="button"
                                        @click="openDetail(c)"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[#4A5F62] hover:bg-gray-100 hover:text-[#14282B] transition"
                                        title="Buka detail"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="!catches.data || catches.data.length === 0">
                                <td colspan="6" class="py-10 text-center text-[12px] text-[#78898B]">
                                    Belum ada catatan tangkapan untuk periode atau filter yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Table Footer / Pagination -->
                <div class="flex flex-col sm:flex-row items-center justify-between border-t border-[#E4E0D8] px-5 py-3.5 gap-3 bg-white">
                    <span class="text-[10px] font-medium text-[#4A5F62]">
                        Menampilkan {{ catches.data?.length || 0 }} dari {{ catches.total || catches.data?.length || 0 }} data
                    </span>

                    <div v-if="catches.links && catches.links.length > 3" class="inline-flex items-center gap-1">
                        <Link
                            v-for="(link, idx) in catches.links"
                            :key="idx"
                            :href="link.url || '#'"
                            v-html="link.label"
                            :class="[
                                'px-3 py-1.5 rounded-[9px] text-[10px] font-bold transition',
                                link.active
                                    ? 'bg-[#0F2F33] text-white'
                                    : link.url
                                        ? 'bg-[#F5F3EF] text-[#4A5F62] hover:bg-gray-200'
                                        : 'text-[#A3ABAD] cursor-not-allowed bg-[#F5F3EF]'
                            ]"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Modal (Read-Only) -->
        <div
            v-if="selectedCatch"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm transition-opacity"
            @click.self="closeDetail"
        >
            <div class="w-full max-w-md rounded-[20px] border border-[#E4E0D8] bg-white p-6 shadow-2xl">
                <div class="flex items-center justify-between border-b border-[#E4E0D8] pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#E3EFED] font-extrabold text-[#0F2F33] text-xs">
                            {{ selectedCatch.species_initials }}
                        </div>
                        <h3 class="text-base font-extrabold text-[#14282B]">
                            Detail Tangkapan Posko
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="closeDetail"
                        class="p-1 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-4 space-y-3 text-[12px]">
                    <div class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-[#4A5F62]">Jenis Spesies:</span>
                        <strong class="text-[#14282B]">{{ selectedCatch.species_name }}</strong>
                    </div>
                    <div class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-[#4A5F62]">Tanggal Tangkap:</span>
                        <span class="font-bold text-[#14282B]">{{ selectedCatch.capture_date_formatted }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-[#4A5F62]">Berat Bersih:</span>
                        <strong class="text-[#14282B]">{{ selectedCatch.weight_formatted }}</strong>
                    </div>
                    <div class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-[#4A5F62]">Status Penjualan:</span>
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                selectedCatch.is_sold
                                    ? 'bg-[#D3F0DC] text-[#14532D]'
                                    : 'bg-[#F6E6B8] text-[#5A4300]'
                            ]"
                        >
                            {{ selectedCatch.status_badge }}
                        </span>
                    </div>
                    <div v-if="selectedCatch.price_per_kg" class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-[#4A5F62]">Harga Jual Etalase:</span>
                        <span class="font-bold text-[#14282B]">{{ selectedCatch.price_per_kg }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-[#4A5F62]">Total Pendapatan:</span>
                        <strong class="text-base font-extrabold text-[#C2410C]">{{ selectedCatch.pendapatan_formatted }}</strong>
                    </div>
                    <div v-if="selectedCatch.species_description" class="pt-2">
                        <p class="text-[10px] text-gray-500 italic">
                            Catatan: {{ selectedCatch.species_description }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        @click="closeDetail"
                        class="rounded-full bg-[#0F2F33] px-5 py-2 text-xs font-bold text-white hover:bg-[#194247] transition"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </NelayanLayout>
</template>
