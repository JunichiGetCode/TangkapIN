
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
    marketSummary: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            month: new Date().getMonth() + 1,
            year: new Date().getFullYear(),
        }),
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

const currentMonth = computed(() => Number(props.filters.month));
const currentYear = computed(() => Number(props.filters.year));

const groups = computed(() => [
    {
        key: 'tinggi',
        title: 'Rekomendasi Tinggi',
        description: 'Spesies dengan prioritas tinggi berdasarkan data pasar.',
        items: props.recommendations.tinggi ?? [],
    },
    {
        key: 'netral',
        title: 'Netral',
        description: 'Spesies dengan kondisi permintaan pasar relatif stabil.',
        items: props.recommendations.netral ?? [],
    },
    {
        key: 'dibatasi',
        title: 'Dibatasi / Waspada',
        description: 'Spesies yang memerlukan perhatian sebelum ditangkap.',
        items: props.recommendations.dibatasi ?? [],
    },
]);

const totalSpecies = computed(() => props.marketSummary.length);

const speciesWithSales = computed(() =>
    props.marketSummary.filter(item => Number(item.sold_kg) > 0).length
);

const totalStock = computed(() =>
    props.marketSummary.reduce(
        (total, item) => total + Number(item.stock_kg ?? 0),
        0
    )
);

function changeMonth(event) {
    router.get('/nelayan/rekomendasi', {
        month: Number(event.target.value),
        year: currentYear.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function formatCurrency(value) {
    if (value === null || value === undefined || value === '') {
        return 'Belum tersedia';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value));
}

function formatNumber(value) {
    return new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 2,
    }).format(Number(value ?? 0));
}

function formatOptional(value, suffix = '') {
    if (value === null || value === undefined || value === '') {
        return 'Belum tersedia';
    }

    return `${value}${suffix}`;
}
</script>

<template>
    <Head title="Rekomendasi Spesies Ikan" />

    <NelayanLayout>
        <div class="max-w-7xl mx-auto px-4 py-8 space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">
                    Rekomendasi Spesies Ikan
                </h1>
                <p class="mt-2 text-sm text-slate-500">
                    Panduan memilih target tangkapan berdasarkan informasi pasar
                    dan keberlanjutan sumber daya laut.
                </p>
            </div>

            <!-- Filter periode -->
            <div class="rounded-2xl bg-white border border-slate-200 p-5">
                <label class="block text-sm font-semibold text-slate-700 mb-2">
                    Pilih Bulan
                </label>

                <select
                    :value="currentMonth"
                    @change="changeMonth"
                    class="w-full md:w-64 rounded-lg border-slate-300"
                >
                    <option
                        v-for="(month, index) in months"
                        :key="index"
                        :value="index + 1"
                    >
                        {{ month }}
                    </option>
                </select>

                <p class="text-xs text-slate-500 mt-2">
                    Periode: {{ months[currentMonth - 1] }} {{ currentYear }}
                </p>
            </div>

            <!-- Ringkasan pasar -->
            <section class="space-y-3">
                <h2 class="text-lg font-bold text-slate-800">
                    Ringkasan Data Pasar
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl bg-white border border-slate-200 p-5">
                        <p class="text-sm text-slate-500">
                            Spesies Terdaftar
                        </p>
                        <p class="mt-2 text-2xl font-bold text-slate-800">
                            {{ totalSpecies }}
                        </p>
                    </div>

                    <div class="rounded-2xl bg-white border border-slate-200 p-5">
                        <p class="text-sm text-slate-500">
                            Spesies dengan Penjualan Lunas
                        </p>
                        <p class="mt-2 text-2xl font-bold text-slate-800">
                            {{ speciesWithSales }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Pada periode yang dipilih
                        </p>
                    </div>

                    <div class="rounded-2xl bg-white border border-slate-200 p-5">
                        <p class="text-sm text-slate-500">
                            Stok Produk Aktif
                        </p>
                        <p class="mt-2 text-2xl font-bold text-slate-800">
                            {{ formatNumber(totalStock) }} kg
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Stok saat ini, bukan stok historis
                        </p>
                    </div>
                </div>
            </section>

            <!-- Empty state -->
            <div
                v-if="!hasData"
                class="rounded-2xl border border-slate-200 bg-white p-10 text-center"
            >
                <h2 class="text-lg font-semibold text-slate-700">
                    Data Rekomendasi Belum Tersedia
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Belum tersedia rekomendasi spesies yang dapat ditampilkan
                    untuk periode ini. Data transaksi pasar dan indikator
                    keberlanjutan masih perlu dilengkapi.
                </p>
            </div>

            <!-- Kartu rekomendasi yang tersimpan -->
            <div v-else class="space-y-8">
                <section
                    v-for="group in groups"
                    :key="group.key"
                    class="space-y-4"
                >
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">
                            {{ group.title }}
                        </h2>
                        <p class="text-sm text-slate-500">
                            {{ group.description }}
                        </p>
                    </div>

                    <div
                        v-if="group.items.length === 0"
                        class="rounded-xl border border-dashed border-slate-200 p-5 text-sm text-slate-500"
                    >
                        Tidak ada spesies dalam kategori ini.
                    </div>

                    <div
                        v-else
                        class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"
                    >
                        <article
                            v-for="item in group.items"
                            :key="item.advisory_id"
                            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                        >
                            <h3 class="text-lg font-bold text-slate-800">
                                {{ item.species?.name ?? 'Spesies Ikan' }}
                            </h3>

                            <p class="mt-3 text-sm text-slate-600">
                                Estimasi Harga:
                                <strong>
                                    {{ formatCurrency(item.estimated_price_per_kg) }}
                                    <span v-if="item.estimated_price_per_kg != null">/kg</span>
                                </strong>
                            </p>

                            <p class="mt-2 text-sm text-slate-600">
                                Rata-rata Serapan:
                                {{ formatOptional(item.avg_absorption_days, ' hari') }}
                            </p>

                            <p class="mt-2 text-sm text-slate-600">
                                Tren Permintaan:
                                <strong class="capitalize">
                                    {{ item.demand_trend ?? 'Belum tersedia' }}
                                </strong>
                            </p>

                            <p class="mt-2 text-sm text-slate-600">
                                Status Keberlanjutan:
                                <strong class="capitalize">
                                    {{ item.sustainability_status ?? 'Belum diverifikasi' }}
                                </strong>
                            </p>

                            <p
                                v-if="item.advisory_notes"
                                class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600"
                            >
                                {{ item.advisory_notes }}
                            </p>
                        </article>
                    </div>
                </section>
            </div>

            <!-- Informasi keberlanjutan -->
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-sm text-emerald-800">
                    SDG 14 — Jaga ekosistem laut dengan memperhatikan status
                    keberlanjutan spesies sebelum menentukan target tangkapan.
                    Status ekologis perlu didukung data konservasi yang valid.
                </p>
            </div>
        </div>
    </NelayanLayout>
</template>
