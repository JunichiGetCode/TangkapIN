
<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import NelayanLayout from '@/Layouts/NelayanLayout.vue';

const props = defineProps({
    recommendations: {
        type: Object,
        default: () => ({
            tinggi: [],
            netral: [],
            dibatasi: [],
        }),
    },
    unclassified: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            month: new Date().getMonth() + 1,
            year: new Date().getFullYear(),
            zone: null,
        }),
    },
    availableZones: {
        type: Array,
        default: () => [],
    },
    hasData: {
        type: Boolean,
        default: false,
    },
});

const months = [
    'Januari', 'Februari', 'Maret', 'April',
    'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember',
];

const month = computed(() => Number(props.filters.month));
const year = computed(() => Number(props.filters.year));
const zone = computed(() => props.filters.zone ?? '');

const groups = computed(() => [
    {
        key: 'tinggi',
        title: 'Rekomendasi Tinggi',
        description: 'Spesies yang berpotensi diprioritaskan berdasarkan kondisi pasar.',
        badge: 'Prioritas',
        badgeClass: 'bg-emerald-100 text-emerald-800',
        items: props.recommendations.tinggi ?? [],
    },
    {
        key: 'netral',
        title: 'Netral',
        description: 'Spesies dengan kondisi pasar yang relatif seimbang.',
        badge: 'Netral',
        badgeClass: 'bg-amber-100 text-amber-800',
        items: props.recommendations.netral ?? [],
    },
    {
        key: 'dibatasi',
        title: 'Dibatasi / Waspada',
        description: 'Spesies yang perlu dipertimbangkan kembali sebelum ditangkap.',
        badge: 'Perhatian',
        badgeClass: 'bg-red-100 text-red-800',
        items: props.recommendations.dibatasi ?? [],
    },
]);

function updateFilters(selectedMonth, selectedZone) {
    router.get('/nelayan/rekomendasi', {
        month: selectedMonth,
        year: year.value,
        ...(selectedZone ? { zone: selectedZone } : {}),
    }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function changeMonth(event) {
    updateFilters(Number(event.target.value), '');
}

function changeZone(event) {
    updateFilters(month.value, event.target.value);
}

function rupiah(value) {
    if (value === null || value === undefined || value === '') {
        return 'Belum tersedia';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value));
}

function displayValue(value, suffix = '') {
    if (value === null || value === undefined || value === '') {
        return 'Belum tersedia';
    }

    return `${value}${suffix}`;
}

function conservationLabel(status) {
    return {
        aman: 'Aman (status tercatat)',
        waspada: 'Waspada',
        overfished: 'Overfished',
    }[status] ?? 'Belum diverifikasi';
}

function isAtRisk(status) {
    return status === 'waspada' || status === 'overfished';
}
</script>

<template>
    <Head title="Rekomendasi Spesies Ikan" />

    <NelayanLayout>
        <div class="max-w-7xl mx-auto px-4 py-8 space-y-6">
            <!-- Judul -->
            <div>
                <h1 class="text-2xl font-bold text-slate-800">
                    Rekomendasi Spesies Ikan
                </h1>
                <p class="mt-2 text-sm text-slate-500">
                    Temukan spesies ikan yang layak dipertimbangkan
                    sebagai target tangkapan berdasarkan kondisi pasar
                    dan keberlanjutan laut.
                </p>
            </div>

            <!-- Filter -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col md:flex-row gap-4">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Pilih Bulan
                        </label>
                        <select
                            :value="month"
                            @change="changeMonth"
                            class="w-full md:w-64 rounded-lg border-slate-300"
                        >
                            <option
                                v-for="(name, index) in months"
                                :key="index"
                                :value="index + 1"
                            >
                                {{ name }}
                            </option>
                        </select>
                    </div>

                    <div v-if="availableZones.length > 0">
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Zona Penangkapan
                        </label>
                        <select
                            :value="zone"
                            @change="changeZone"
                            class="w-full md:w-64 rounded-lg border-slate-300"
                        >
                            <option value="">Semua Zona</option>
                            <option
                                v-for="item in availableZones"
                                :key="item"
                                :value="item"
                            >
                                {{ item }}
                            </option>
                        </select>
                    </div>
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    Periode: {{ months[month - 1] }} {{ year }}
                    <span v-if="zone"> · Zona: {{ zone }}</span>
                </p>

                
            </section>

            <!-- Pesan ketika rekomendasi belum tersedia -->
            <section
                v-if="!hasData"
                class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center"
            >
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                    <svg
                        class="h-7 w-7 text-slate-500"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.7"
                            d="M12 9v4m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3Z"
                        />
                    </svg>
                </div>

                <h2 class="text-lg font-bold text-slate-800">
                    Rekomendasi Ikan Belum Tersedia
                </h2>

                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                    Data transaksi dan kondisi pasar pada periode ini
                    belum cukup untuk menghasilkan rekomendasi spesies
                    yang dapat dipertanggungjawabkan.
                </p>

                <p class="mt-3 text-xs text-slate-400">
                    Silakan pilih bulan lain atau periksa kembali setelah
                    data pasar diperbarui.
                </p>
            </section>

            <!-- Kelompok rekomendasi -->
            <div v-else class="space-y-8">
                <section
                    v-for="group in groups"
                    :key="group.key"
                    class="space-y-4"
                >
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">
                            {{ group.title }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ group.description }}
                        </p>
                    </div>

                    <div
                        v-if="group.items.length === 0"
                        class="rounded-xl border border-dashed border-slate-200 bg-white p-5 text-sm text-slate-500"
                    >
                        Belum ada spesies pada kategori ini.
                    </div>

                    <div
                        v-else
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="item in group.items"
                            :key="item.advisory_id"
                            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h3 class="text-lg font-bold text-slate-800">
                                    {{ item.species?.name ?? 'Spesies Ikan' }}
                                </h3>

                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold"
                                    :class="group.badgeClass"
                                >
                                    {{ group.badge }}
                                </span>
                            </div>

                            <div
                                v-if="isAtRisk(item.sustainability_status)"
                                class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                            >
                                <strong>Peringatan keberlanjutan!</strong>
                                Status spesies:
                                {{ conservationLabel(item.sustainability_status) }}.
                                Hindari menjadikannya target prioritas
                                tanpa panduan konservasi yang valid.
                            </div>

                            <div class="mt-4 space-y-3 text-sm text-slate-600">
                                <div class="flex justify-between gap-3">
                                    <span>Estimasi Harga</span>
                                    <strong class="text-right text-slate-800">
                                        {{ rupiah(item.estimated_price_per_kg) }}
                                        <span v-if="item.estimated_price_per_kg != null">/kg</span>
                                    </strong>
                                </div>

                                <div class="flex justify-between gap-3">
                                    <span>Tren Permintaan</span>
                                    <strong class="text-right capitalize text-slate-800">
                                        {{ item.demand_trend ?? 'Belum tersedia' }}
                                    </strong>
                                </div>

                                <div class="flex justify-between gap-3">
                                    <span>Estimasi Serapan</span>
                                    <strong class="text-right text-slate-800">
                                        {{ displayValue(item.avg_absorption_days, ' hari') }}
                                    </strong>
                                </div>

                                <div class="flex justify-between gap-3">
                                    <span>Keberlanjutan</span>
                                    <strong class="text-right text-slate-800">
                                        {{ conservationLabel(item.sustainability_status) }}
                                    </strong>
                                </div>

                                <div
                                    v-if="item.fishing_zone"
                                    class="flex justify-between gap-3"
                                >
                                    <span>Zona</span>
                                    <strong class="text-right text-slate-800">
                                        {{ item.fishing_zone }}
                                    </strong>
                                </div>

                                <div
                                    v-if="item.season_name"
                                    class="flex justify-between gap-3"
                                >
                                    <span>Musim</span>
                                    <strong class="text-right text-slate-800">
                                        {{ item.season_name }}
                                    </strong>
                                </div>
                            </div>

                            <p
                                v-if="item.advisory_notes"
                                class="mt-4 rounded-lg bg-slate-50 p-3 text-sm leading-6 text-slate-600"
                            >
                                {{ item.advisory_notes }}
                            </p>
                        </article>
                    </div>
                </section>
            </div>

            <!-- Informasi produk yang belum memiliki cukup data pasar -->
            <section
                v-if="unclassified.length > 0"
                class="space-y-4"
            >
                <div>
                    <h2 class="text-xl font-bold text-slate-800">
                        Informasi Pasar — Data Belum Cukup
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Produk ikan yang tersedia di TangkapIN,
                        tetapi belum dapat dikategorikan berdasarkan
                        permintaan pasar.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="item in unclassified"
                        :key="item.advisory_id"
                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h3 class="text-lg font-bold text-slate-800">
                                {{ item.species?.name ?? 'Spesies Ikan' }}
                            </h3>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                Data Terbatas
                            </span>
                        </div>

                        <div class="mt-4 space-y-3 text-sm text-slate-600">
                            <div class="flex justify-between gap-3">
                                <span>Estimasi Harga</span>
                                <strong class="text-right text-slate-800">
                                    {{ rupiah(item.estimated_price_per_kg) }}
                                    <span v-if="item.estimated_price_per_kg != null">/kg</span>
                                </strong>
                            </div>

                            <div class="flex justify-between gap-3">
                                <span>Tren Permintaan</span>
                                <strong class="text-right text-slate-800">
                                    Belum tersedia
                                </strong>
                            </div>

                            <div class="flex justify-between gap-3">
                                <span>Estimasi Serapan</span>
                                <strong class="text-right text-slate-800">
                                    Belum tersedia
                                </strong>
                            </div>

                            <div class="flex justify-between gap-3">
                                <span>Keberlanjutan</span>
                                <strong class="text-right text-slate-800">
                                    {{ conservationLabel(item.sustainability_status) }}
                                </strong>
                            </div>
                        </div>

                        <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm leading-6 text-slate-600">
                            Data penjualan belum cukup untuk menentukan
                            prioritas penangkapan spesies ini.
                        </p>
                    </article>
                </div>
            </section>

            <!-- Informasi SDG 14 -->
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-sm leading-6 text-emerald-800">
                    <strong>SDG 14 — Ekosistem Laut.</strong>
                    Rekomendasi berdasarkan permintaan pasar tidak
                    otomatis berarti spesies aman ditangkap.
                    Perhatikan status keberlanjutan dan ketentuan
                    konservasi sebelum menentukan target melaut.
                </p>
            </div>
        </div>
    </NelayanLayout>
</template>
