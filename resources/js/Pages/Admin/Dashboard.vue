<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';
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
            totalPanen: '8.420',
            panenPersentase: 12.4,
            produkTayang: 142,
            stokHampirHabis: 3,
            pesananLunas: 18,
            penggunaAktif: 65,
            totalNelayan: 24,
            totalCustomer: 41,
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
        default: () => ({
            labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
            panen: [1800, 2400, 2100, 2120],
            penjualan: [1400, 1950, 1850, 1900],
        }),
    },
    tanggalHariIni: {
        type: String,
        default: 'Selasa, 28 Januari 2025',
    },
});

const chartData = {
    labels: props.chart?.labels || ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
    datasets: [
        {
            label: 'Panen',
            backgroundColor: '#0F2F33',
            borderRadius: 6,
            data: props.chart?.panen || [1800, 2400, 2100, 2120],
        },
        {
            label: 'Penjualan',
            backgroundColor: '#C2410C',
            borderRadius: 6,
            data: props.chart?.penjualan || [1400, 1950, 1850, 1900],
        },
    ],
};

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
            titleFont: { family: "'Plus Jakarta Sans', sans-serif", weight: 700 },
            bodyFont: { family: "'Plus Jakarta Sans', sans-serif" },
            padding: 10,
            cornerRadius: 8,
        },
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: {
                font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: 600 },
                color: '#738587',
            },
        },
        y: {
            beginAtZero: true,
            grid: { color: '#E4E0D8', borderDash: [4, 4] },
            ticks: {
                font: { family: "'Plus Jakarta Sans', sans-serif", size: 10, weight: 600 },
                color: '#738587',
                callback: (v) => v.toLocaleString('id-ID') + ' Kg',
            },
        },
    },
};
</script>

<template>
    <AdminLayout activeMenu="dashboard">
        <template #header-title>
            <h1 class="text-[28px] font-extrabold tracking-[-0.7px] text-[#14282B]">
                Dashboard
            </h1>
            <p class="text-[11px] font-semibold text-[#4A5F62]">
                {{ tanggalHariIni }}
            </p>
        </template>

        <!-- Ringkasan Dashboard (4 Stat Cards) -->
        <section class="mb-7 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
            <!-- Card 1: Total Panen Bulan Ini -->
            <div
                class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Total Panen Bulan Ini
                        </span>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="text-[26px] font-extrabold tracking-[-0.5px] text-[#14282B]">
                                {{ stats.totalPanen }}
                            </span>
                            <span class="text-[14px] font-bold text-[#14282B]">Kg</span>
                        </div>
                    </div>
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DCE9E9] text-[#0F2F33]"
                    >
                        <!-- Scale / Fish Icon -->
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            viewBox="0 0 24 24"
                        >
                            <path d="M12 2a10 10 0 0 1 10 10c0 4.5-5 8-10 10S2 16.5 2 12A10 10 0 0 1 12 2z" />
                            <path d="M7 12c1.5-2 3.5-3 5-3s3.5 1 5 3" />
                            <circle cx="16" cy="9" r="1" fill="currentColor" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <span
                        class="inline-flex items-center text-[10px] font-bold"
                        :class="stats.panenPersentase >= 0 ? 'text-[#14532D]' : 'text-[#B91C1C]'"
                    >
                        {{ stats.panenPersentase >= 0 ? '+' : '' }}{{ stats.panenPersentase }}% dari bulan lalu
                    </span>
                </div>
            </div>

            <!-- Card 2: Produk Tayang di Etalase -->
            <div
                class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Produk Tayang di Etalase
                        </span>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="text-[26px] font-extrabold tracking-[-0.5px] text-[#14282B]">
                                {{ stats.produkTayang }}
                            </span>
                        </div>
                    </div>
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#D6E4F2] text-[#1E40AF]"
                    >
                        <!-- Storefront Icon -->
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            viewBox="0 0 24 24"
                        >
                            <path d="M3 9l2-5h14l2 5" />
                            <path d="M21 9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9" />
                            <path d="M10 13a2 2 0 0 0 4 0" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-[10px] font-bold text-[#B45309]">
                        {{ stats.stokHampirHabis }} stok hampir habis
                    </span>
                </div>
            </div>

            <!-- Card 3: Pesanan Lunas Perlu Diproses -->
            <div
                class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Pesanan Lunas Perlu Diproses
                        </span>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="text-[26px] font-extrabold tracking-[-0.5px] text-[#14282B]">
                                {{ stats.pesananLunas }}
                            </span>
                        </div>
                    </div>
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#FAE1D6] text-[#C2410C]"
                    >
                        <!-- Package / Order Icon -->
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            viewBox="0 0 24 24"
                        >
                            <rect x="1" y="3" width="15" height="13" rx="1" />
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                            <circle cx="5.5" cy="18.5" r="2.5" />
                            <circle cx="18.5" cy="18.5" r="2.5" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-[10px] font-bold text-[#B91C1C]">
                        Perlu ditangani hari ini
                    </span>
                </div>
            </div>

            <!-- Card 4: Pengguna Aktif -->
            <div
                class="flex flex-col justify-between rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#4A5F62]">
                            Pengguna Aktif
                        </span>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="text-[26px] font-extrabold tracking-[-0.5px] text-[#14282B]">
                                {{ stats.penggunaAktif }}
                            </span>
                        </div>
                    </div>
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F6E6B8] text-[#854D0E]"
                    >
                        <!-- Users Icon -->
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            viewBox="0 0 24 24"
                        >
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-[10px] font-bold text-[#4A5F62]">
                        {{ stats.totalNelayan }} nelayan, {{ stats.totalCustomer }} customer
                    </span>
                </div>
            </div>
        </section>

        <!-- Tables Row: Data Panen Terbaru & Pesanan Masuk -->
        <section class="mb-7 grid grid-cols-1 gap-6 xl:grid-cols-2">
            <!-- Table 1: Data Panen Terbaru -->
            <div
                class="overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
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
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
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
                                <td colspan="4" class="px-6 py-8 text-center text-[12px] font-semibold text-[#738587]">
                                    Belum ada data panen tercatat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Table 2: Pesanan Masuk -->
            <div
                class="overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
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
                                        <span
                                            class="inline-flex items-center rounded-full bg-[#D3F0DC] px-2 py-0.5 text-[10px] font-bold text-[#14532D]"
                                        >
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
                                <td colspan="4" class="px-6 py-8 text-center text-[12px] font-semibold text-[#738587]">
                                    Belum ada pesanan lunas menunggu.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Chart Section: Panen vs Penjualan per Minggu -->
        <section
            class="rounded-[19px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
        >
            <div class="mb-4">
                <h2 class="text-[15px] font-extrabold text-[#14282B]">
                    Panen vs Penjualan per Minggu
                </h2>
                <p class="text-[11px] font-semibold text-[#4A5F62]">
                    Perbandingan berat hasil panen dan produk terjual bulan ini
                </p>
            </div>
            <div class="h-64 w-full">
                <Bar :data="chartData" :options="chartOptions" />
            </div>
        </section>
    </AdminLayout>
</template>
