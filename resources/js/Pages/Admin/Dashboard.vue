<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Bar } from 'vue-chartjs';
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
} from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            totalPanen: '0',
            panenPersentase: 0,
            produkTayang: 0,
            stokHampirHabis: 0,
            pesananLunas: 0,
            penggunaAktif: 0,
            totalNelayan: 0,
            totalCustomer: 0,
        }),
    },
    panenTerbaru: {
        type: Array,
        default: () => [],
    },
    pesananMasuk: {
        type: Array,
        default: () => [],
    },
    jumlahLunasBaru: {
        type: Number,
        default: 0,
    },
    chart: {
        type: Object,
        default: () => ({ labels: [], panen: [], penjualan: [] }),
    },
    economicReport: {
        type: Object,
        default: () => ({
            period_type: 'monthly',
            reference_date: '',
            period_start: '',
            period_end: '',
            total_panen: 0,
            total_penjualan: 0,
            rasio_serapan: null,
            has_data: false,
        }),
    },
    presets: {
        type: Array,
        default: () => [],
    },
    tanggalHariIni: {
        type: String,
        default: '',
    },
});

// -----------------------------------------------------------------------------
// FILTER EVALUASI EKONOMI
// -----------------------------------------------------------------------------

const periodOptions = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'monthly', label: 'Bulanan' },
    { value: 'yearly', label: 'Tahunan' },
];

const filterPeriod = ref(props.economicReport.period_type || 'monthly');

const filterDate = ref(
    props.economicReport.reference_date || new Date().toISOString().slice(0, 10)
);

function applyEconomicFilter() {
    if (!filterDate.value) return;

    router.get(
        route('admin.dashboard'),
        {
            period_type: filterPeriod.value,
            reference_date: filterDate.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

// -----------------------------------------------------------------------------
// FORMAT DATA
// -----------------------------------------------------------------------------

function formatKg(value) {
    return Number(value ?? 0).toLocaleString('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDate(value) {
    if (!value) return '-';

    const date = new Date(`${value}T00:00:00`);

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(date);
}

const periodLabel = computed(() => {
    return periodOptions.find(
        (option) => option.value === props.economicReport.period_type
    )?.label || 'Bulanan';
});

const formattedRatio = computed(() => {
    const ratio = props.economicReport.rasio_serapan;

    if (ratio === null || ratio === undefined) return null;

    return `${formatKg(ratio)}%`;
});

// -----------------------------------------------------------------------------
// CRUD PRESET LAPORAN
// -----------------------------------------------------------------------------

const editingPresetId = ref(null);

const presetForm = useForm({
    name: '',
    period_type: props.economicReport.period_type || 'monthly',
    reference_date: props.economicReport.reference_date || '',
});

function resetPresetForm() {
    editingPresetId.value = null;

    presetForm.reset();
    presetForm.clearErrors();

    presetForm.name = '';
    presetForm.period_type = filterPeriod.value;
    presetForm.reference_date = filterDate.value;
}

function editPreset(preset) {
    editingPresetId.value = preset.preset_id;

    presetForm.clearErrors();

    presetForm.name = preset.name;
    presetForm.period_type = preset.period_type;
    presetForm.reference_date = preset.reference_date;
}

function savePreset() {
    if (!presetForm.reference_date) return;

    if (editingPresetId.value) {
        presetForm.put(
            route('admin.economic-reports.presets.update', {
                presetId: editingPresetId.value,
            }),
            {
                preserveScroll: true,
                onSuccess: resetPresetForm,
            }
        );

        return;
    }

    presetForm.post(
        route('admin.economic-reports.presets.store'),
        {
            preserveScroll: true,
            onSuccess: resetPresetForm,
        }
    );
}

function deletePreset(preset) {
    const confirmed = window.confirm(
        `Hapus preset laporan "${preset.name}"? Data panen dan transaksi tidak akan terhapus.`
    );

    if (!confirmed) return;

    router.delete(
        route('admin.economic-reports.presets.destroy', {
            presetId: preset.preset_id,
        }),
        {
            preserveScroll: true,
        }
    );
}

function applyPreset(preset) {
    filterPeriod.value = preset.period_type;
    filterDate.value = preset.reference_date;

    router.get(
        route('admin.dashboard'),
        {
            period_type: preset.period_type,
            reference_date: preset.reference_date,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
}

// -----------------------------------------------------------------------------
// GRAFIK REAKTIF TERHADAP PROPS INERTIA
// -----------------------------------------------------------------------------

const chartData = computed(() => ({
    labels: props.chart?.labels ?? [],

    datasets: [
        {
            label: 'Volume Panen',
            backgroundColor: '#0F2F33',
            borderRadius: 6,
            data: props.chart?.panen ?? [],
        },
        {
            label: 'Volume Penjualan',
            backgroundColor: '#C2410C',
            borderRadius: 6,
            data: props.chart?.penjualan ?? [],
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,

    plugins: {
        legend: {
            position: 'top',
            align: 'end',

            labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 8,
                boxHeight: 8,
                padding: 18,

                font: {
                    family: "'Plus Jakarta Sans', sans-serif",
                    size: 11,
                    weight: 600,
                },

                color: '#4A5F62',
            },
        },

        tooltip: {
            backgroundColor: '#0F2F33',

            titleFont: {
                family: "'Plus Jakarta Sans', sans-serif",
                weight: 700,
            },

            bodyFont: {
                family: "'Plus Jakarta Sans', sans-serif",
            },

            padding: 10,
            cornerRadius: 8,
        },
    },

    scales: {
        x: {
            grid: {
                display: false,
            },

            ticks: {
                font: {
                    family: "'Plus Jakarta Sans', sans-serif",
                    size: 11,
                    weight: 600,
                },

                color: '#738587',
            },
        },

        y: {
            beginAtZero: true,

            grid: {
                color: '#E4E0D8',
                borderDash: [4, 4],
            },

            ticks: {
                font: {
                    family: "'Plus Jakarta Sans', sans-serif",
                    size: 10,
                    weight: 600,
                },

                color: '#738587',

                callback: (value) =>
                    `${value.toLocaleString('id-ID')} Kg`,
            },
        },
    },
};
</script>

<template>
    <AdminLayout activeMenu="dashboard">
        <template #header-title>
            <div>
                <h1 class="text-[28px] font-extrabold tracking-[-0.7px] text-[#14282B]">
                    Dashboard
                </h1>

                <p class="text-[11px] font-semibold text-[#4A5F62]">
                    {{ tanggalHariIni }}
                </p>
            </div>
        </template>

        <!-- RINGKASAN DASHBOARD -->
        <section class="mb-7 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
            <!-- CARD 1: TOTAL PANEN -->
            <div class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Total Panen Bulan Ini
                        </span>

                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="text-[26px] font-extrabold text-[#14282B]">
                                {{ stats.totalPanen }}
                            </span>

                            <span class="text-[14px] font-bold text-[#14282B]">
                                Kg
                            </span>
                        </div>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DCE9E9] text-[#0F2F33]">
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 2a10 10 0 0 1 10 10c0 4.5-5 8-10 10S2 16.5 2 12A10 10 0 0 1 12 2z"
                            />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M7 12c1.5-2 3.5-3 5-3s3.5 1 5 3"
                            />
                            <circle cx="16" cy="9" r="1" fill="currentColor" />
                        </svg>
                    </div>
                </div>

                <div class="mt-3">
                    <span
                        class="text-[10px] font-bold"
                        :class="stats.panenPersentase >= 0 ? 'text-[#14532D]' : 'text-[#B91C1C]'"
                    >
                        {{ stats.panenPersentase >= 0 ? '+' : '' }}{{ stats.panenPersentase }}% dari bulan lalu
                    </span>
                </div>
            </div>

            <!-- CARD 2: PRODUK TAYANG -->
            <div class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Produk Tayang di Etalase
                        </span>

                        <div class="mt-2 text-[26px] font-extrabold text-[#14282B]">
                            {{ stats.produkTayang }}
                        </div>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#D6E4F2] text-[#1E40AF]">
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M3 9l2-5h14l2 5M21 9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9m7 4a2 2 0 0 0 4 0"
                            />
                        </svg>
                    </div>
                </div>

                <div class="mt-3 text-[10px] font-bold text-[#B45309]">
                    {{ stats.stokHampirHabis }} stok hampir habis
                </div>
            </div>

            <!-- CARD 3: PESANAN LUNAS -->
            <div class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Pesanan Lunas Perlu Diproses
                        </span>

                        <div class="mt-2 text-[26px] font-extrabold text-[#14282B]">
                            {{ stats.pesananLunas }}
                        </div>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#FAE1D6] text-[#C2410C]">
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <rect x="1" y="3" width="15" height="13" rx="1" />
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                            <circle cx="5.5" cy="18.5" r="2.5" />
                            <circle cx="18.5" cy="18.5" r="2.5" />
                        </svg>
                    </div>
                </div>

                <div class="mt-3 text-[10px] font-bold text-[#B91C1C]">
                    Perlu ditangani hari ini
                </div>
            </div>

            <!-- CARD 4: PENGGUNA AKTIF -->
            <div class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Pengguna Aktif
                        </span>

                        <div class="mt-2 text-[26px] font-extrabold text-[#14282B]">
                            {{ stats.penggunaAktif }}
                        </div>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F6E6B8] text-[#854D0E]">
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                            />
                            <circle cx="9" cy="7" r="4" />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"
                            />
                        </svg>
                    </div>
                </div>

                <div class="mt-3 text-[10px] font-bold text-[#4A5F62]">
                    {{ stats.totalNelayan }} nelayan, {{ stats.totalCustomer }} customer
                </div>
            </div>
        </section>

        <!-- EVALUASI EKONOMI TAN-47 -->
        <section id="evaluasi-ekonomi" class="mb-7 scroll-mt-24 rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-sm md:p-6">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <h2 class="text-[17px] font-extrabold text-[#14282B]">
                        Evaluasi Ekonomi dan Serapan Pasar
                    </h2>

                    <p class="mt-1 text-[11px] font-semibold text-[#4A5F62]">
                        Bandingkan volume hasil panen dengan volume penjualan yang telah dibayar.
                    </p>
                </div>

                <!-- FILTER PERIODE -->
                <form
                    class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1fr_auto]"
                    @submit.prevent="applyEconomicFilter"
                >
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                            Periode
                        </span>

                        <select
                            v-model="filterPeriod"
                            class="min-w-[145px] rounded-xl border border-[#D9D5CC] bg-white px-3 py-2.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                        >
                            <option
                                v-for="option in periodOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                            Tanggal Acuan
                        </span>

                        <input
                            v-model="filterDate"
                            type="date"
                            required
                            class="rounded-xl border border-[#D9D5CC] bg-white px-3 py-2.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                        />
                    </label>

                    <button
                        type="submit"
                        class="self-end rounded-xl bg-[#0F2F33] px-5 py-2.5 text-[11px] font-bold text-white transition hover:bg-[#1b4449]"
                    >
                        Terapkan Filter
                    </button>
                </form>
            </div>

            <div class="mt-3 text-[10px] font-semibold text-[#738587]">
                Periode {{ periodLabel }}:
                {{ formatDate(economicReport.period_start) }}
                –
                {{ formatDate(economicReport.period_end) }}
            </div>

            <!-- KARTU ANALISIS EKONOMI -->
            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                <!-- TOTAL PANEN -->
                <div class="rounded-2xl border border-[#E4E0D8] bg-[#F8FAF9] p-4">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                        Total Volume Panen
                    </p>

                    <p class="mt-2 text-[25px] font-extrabold text-[#0F2F33]">
                        {{ formatKg(economicReport.total_panen) }}
                        <span class="text-[13px]">kg</span>
                    </p>

                    <p class="mt-1 text-[10px] font-medium text-[#738587]">
                        Berdasarkan tanggal tangkapan
                    </p>
                </div>

                <!-- TOTAL PENJUALAN -->
                <div class="rounded-2xl border border-[#E4E0D8] bg-[#FDF8F5] p-4">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                        Total Volume Terjual
                    </p>

                    <p class="mt-2 text-[25px] font-extrabold text-[#C2410C]">
                        {{ formatKg(economicReport.total_penjualan) }}
                        <span class="text-[13px]">kg</span>
                    </p>

                    <p class="mt-1 text-[10px] font-medium text-[#738587]">
                        Hanya pesanan yang sudah dibayar
                    </p>
                </div>

                <!-- RASIO SERAPAN -->
                <div class="rounded-2xl border border-[#E4E0D8] bg-[#F8FAF9] p-4">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                        Rasio Serapan Pasar
                    </p>

                    <p class="mt-2 text-[25px] font-extrabold text-[#14282B]">
                        {{ formattedRatio ?? '—' }}
                    </p>

                    <p class="mt-1 text-[10px] font-medium text-[#738587]">
                        {{
                            formattedRatio === null
                                ? 'Tidak dapat dihitung karena volume panen 0 kg'
                                : 'Volume terjual dibandingkan volume panen'
                        }}
                    </p>
                </div>
            </div>

            <!-- KONDISI KOSONG -->
            <div
                v-if="!economicReport.has_data"
                class="mt-5 rounded-xl border border-dashed border-[#D9D5CC] bg-[#FAF9F6] px-4 py-8 text-center"
            >
                <p class="text-[13px] font-bold text-[#4A5F62]">
                    Belum ada data pada periode ini
                </p>

                <p class="mt-1 text-[11px] text-[#738587]">
                    Data panen dan penjualan akan muncul setelah tersedia pada periode yang dipilih.
                </p>
            </div>

            <!-- GRAFIK -->
            <div v-else class="mt-6">
                <div class="mb-4">
                    <h3 class="text-[14px] font-extrabold text-[#14282B]">
                        Perbandingan Panen dan Penjualan
                    </h3>

                    <p class="text-[10px] font-semibold text-[#738587]">
                        Satuan seluruh data pada grafik adalah kilogram (kg).
                    </p>
                </div>

                <div class="h-64 w-full">
                    <Bar :data="chartData" :options="chartOptions" />
                </div>
            </div>
        </section>

        <!-- MANAJEMEN PRESET LAPORAN -->
        <section class="mb-7 rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-sm md:p-6">
            <div class="mb-5">
                <h2 class="text-[16px] font-extrabold text-[#14282B]">
                    Preset Laporan
                </h2>

                <p class="mt-1 text-[11px] font-semibold text-[#4A5F62]">
                    Simpan konfigurasi filter agar laporan dapat dibuka kembali dengan cepat.
                </p>
            </div>

            <!-- FORM CREATE DAN UPDATE PRESET -->
            <form
                class="grid grid-cols-1 gap-3 lg:grid-cols-[1.3fr_1fr_1fr_auto_auto] lg:items-end"
                @submit.prevent="savePreset"
            >
                <label class="flex flex-col gap-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                        Nama Preset
                    </span>

                    <input
                        v-model="presetForm.name"
                        type="text"
                        maxlength="100"
                        placeholder="Contoh: Evaluasi November 2026"
                        class="rounded-xl border border-[#D9D5CC] px-3 py-2.5 text-[12px] text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                    />

                    <span
                        v-if="presetForm.errors.name"
                        class="text-[10px] font-semibold text-red-600"
                    >
                        {{ presetForm.errors.name }}
                    </span>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                        Jenis Periode
                    </span>

                    <select
                        v-model="presetForm.period_type"
                        class="rounded-xl border border-[#D9D5CC] bg-white px-3 py-2.5 text-[12px] text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                    >
                        <option
                            v-for="option in periodOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>

                    <span
                        v-if="presetForm.errors.period_type"
                        class="text-[10px] font-semibold text-red-600"
                    >
                        {{ presetForm.errors.period_type }}
                    </span>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                        Tanggal Acuan
                    </span>

                    <input
                        v-model="presetForm.reference_date"
                        type="date"
                        class="rounded-xl border border-[#D9D5CC] px-3 py-2.5 text-[12px] text-[#14282B] focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                    />

                    <span
                        v-if="presetForm.errors.reference_date"
                        class="text-[10px] font-semibold text-red-600"
                    >
                        {{ presetForm.errors.reference_date }}
                    </span>
                </label>

                <button
                    type="submit"
                    :disabled="presetForm.processing"
                    class="rounded-xl bg-[#0F2F33] px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-[#1b4449] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{
                        presetForm.processing
                            ? 'Menyimpan...'
                            : editingPresetId
                                ? 'Simpan Perubahan'
                                : 'Simpan Preset'
                    }}
                </button>

                <button
                    v-if="editingPresetId"
                    type="button"
                    class="rounded-xl border border-[#D9D5CC] px-4 py-2.5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-[#F3F2EE]"
                    @click="resetPresetForm"
                >
                    Batal Edit
                </button>
            </form>

            <!-- DAFTAR PRESET -->
            <div class="mt-6 overflow-x-auto rounded-xl border border-[#E4E0D8]">
                <table class="w-full min-w-[680px] text-left">
                    <thead class="bg-[#F3F2EE]">
                        <tr>
                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                                Nama Preset
                            </th>

                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                                Periode
                            </th>

                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                                Tanggal Acuan
                            </th>

                            <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                                Dibuat Oleh
                            </th>

                            <th class="px-4 py-3 text-right text-[10px] font-bold uppercase tracking-wide text-[#4A5F62]">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F3F2EE]">
                        <tr
                            v-for="preset in presets"
                            :key="preset.preset_id"
                            class="hover:bg-[#FAF9F6]"
                        >
                            <td class="px-4 py-3 text-[12px] font-bold text-[#14282B]">
                                {{ preset.name }}
                            </td>

                            <td class="px-4 py-3 text-[11px] font-semibold text-[#4A5F62]">
                                {{
                                    periodOptions.find(
                                        (option) => option.value === preset.period_type
                                    )?.label || preset.period_type
                                }}
                            </td>

                            <td class="px-4 py-3 text-[11px] font-semibold text-[#4A5F62]">
                                {{ formatDate(preset.reference_date) }}
                            </td>

                            <td class="px-4 py-3 text-[11px] font-semibold text-[#4A5F62]">
                                {{ preset.creator_name }}
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <button
                                        type="button"
                                        class="rounded-lg bg-[#DCE9E9] px-3 py-1.5 text-[10px] font-bold text-[#0F2F33] hover:bg-[#cbdede]"
                                        @click="applyPreset(preset)"
                                    >
                                        Gunakan
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-lg border border-[#D9D5CC] px-3 py-1.5 text-[10px] font-bold text-[#4A5F62] hover:bg-[#F3F2EE]"
                                        @click="editPreset(preset)"
                                    >
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-[10px] font-bold text-red-700 hover:bg-red-50"
                                        @click="deletePreset(preset)"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="presets.length === 0">
                            <td
                                colspan="5"
                                class="px-4 py-8 text-center text-[11px] font-semibold text-[#738587]"
                            >
                                Belum ada preset laporan. Buat preset pertama menggunakan formulir di atas.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- DATA PANEN TERBARU DAN PESANAN MASUK -->
        <section class="mb-7 grid grid-cols-1 gap-6 xl:grid-cols-2">
            <!-- DATA PANEN TERBARU -->
            <div class="overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-[#E4E0D8] px-6 py-4">
                    <div>
                        <h2 class="text-[15px] font-extrabold text-[#14282B]">
                            Data Panen Terbaru
                        </h2>

                        <p class="text-[11px] font-semibold text-[#4A5F62]">
                            Hasil tangkapan yang baru dicatat
                        </p>
                    </div>

                    <Link
                        :href="route('admin.panen.index')"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#C2410C] px-4 py-2 text-[11px] font-bold text-white shadow-sm transition hover:bg-[#a3360a]"
                    >
                        <svg
                            class="h-3.5 w-3.5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            viewBox="0 0 24 24"
                        >
                            <line x1="12" y1="5" x2="12" y2="19" />
                            <line x1="5" y1="12" x2="19" y2="12" />
                        </svg>

                        <span>Input Panen Baru</span>
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-[#E4E0D8] bg-[#F3F2EE]">
                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    Spesies
                                </th>

                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    Nelayan
                                </th>

                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    Berat
                                </th>

                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    Tanggal
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#F3F2EE]">
                            <tr
                                v-for="panen in panenTerbaru"
                                :key="panen.catch_id"
                                class="transition hover:bg-[#F6F4F0]/60"
                            >
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="text-base">🐟</span>

                                        <span class="text-[12px] font-bold text-[#14282B]">
                                            {{ panen.spesies }}
                                        </span>
                                    </div>
                                </td>

                                <td class="px-6 py-3.5 text-[12px] font-semibold text-[#4A5F62]">
                                    {{ panen.nelayan }}
                                </td>

                                <td class="px-6 py-3.5 text-[12px] font-extrabold text-[#14282B]">
                                    {{ panen.berat }}
                                </td>

                                <td class="px-6 py-3.5 text-[11px] font-semibold text-[#738587]">
                                    {{ panen.tanggal }}
                                </td>
                            </tr>

                            <tr v-if="panenTerbaru.length === 0">
                                <td
                                    colspan="4"
                                    class="px-6 py-8 text-center text-[12px] font-semibold text-[#738587]"
                                >
                                    Belum ada data panen tercatat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PESANAN MASUK -->
            <div class="overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-[#E4E0D8] px-6 py-4">
                    <div>
                        <h2 class="text-[15px] font-extrabold text-[#14282B]">
                            Pesanan Masuk
                        </h2>

                        <p class="text-[11px] font-semibold text-[#4A5F62]">
                            Pesanan lunas menunggu logistik
                        </p>
                    </div>

                    <span
                        v-if="jumlahLunasBaru > 0"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#D3F0DC] px-3 py-1 text-[11px] font-bold text-[#14532D]"
                    >
                        <span class="h-2 w-2 rounded-full bg-[#16A34A]"></span>
                        {{ jumlahLunasBaru }} Lunas Baru
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-[#E4E0D8] bg-[#F3F2EE]">
                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    ID Order
                                </th>

                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    Customer
                                </th>

                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    Pembayaran
                                </th>

                                <th class="px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                                    Aksi Logistik
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#F3F2EE]">
                            <tr
                                v-for="order in pesananMasuk"
                                :key="order.order_id"
                                class="transition hover:bg-[#F6F4F0]/60"
                            >
                                <td class="px-6 py-3.5 text-[12px] font-bold text-[#14282B]">
                                    {{ order.id_order }}
                                </td>

                                <td class="px-6 py-3.5 text-[12px] font-semibold text-[#4A5F62]">
                                    {{ order.customer }}
                                </td>

                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-full bg-[#D3F0DC] px-2 py-0.5 text-[10px] font-bold text-[#14532D]">
                                            Lunas
                                        </span>

                                        <span class="text-[11px] font-semibold text-[#4A5F62]">
                                            {{ order.total }}
                                        </span>
                                    </div>
                                </td>

                                <td class="px-6 py-3.5">
                                    <Link
                                        :href="route('admin.pesanan.index', { status: 'lunas' })"
                                        class="inline-flex items-center rounded-full border border-[#0F2F33] bg-white px-3.5 py-1 text-[11px] font-bold text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white"
                                    >
                                        Tugaskan
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="pesananMasuk.length === 0">
                                <td
                                    colspan="4"
                                    class="px-6 py-8 text-center text-[12px] font-semibold text-[#738587]"
                                >
                                    Belum ada pesanan lunas menunggu.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </AdminLayout>
</template>