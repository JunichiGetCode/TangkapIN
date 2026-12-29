<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import NelayanLayout from '@/Layouts/NelayanLayout.vue';

const props = defineProps({
    rincian: { type: Array, default: () => [] },
    totalPendapatan: { type: Number, default: 0 },
    totalTerjualKg: { type: Number, default: 0 },
    filters: { type: Object, default: () => ({}) },
});

const form = reactive({
    start_date: props.filters.start_date ?? '',
    end_date: props.filters.end_date ?? '',
});

const adaFilter = computed(() => !!(form.start_date || form.end_date));

const rupiah = (n) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n ?? 0);

const kg = (n) =>
    new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(n ?? 0);

const tanggal = (d) =>
    d
        ? new Date(d).toLocaleDateString('id-ID', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
          })
        : '-';

const terapkan = () => {
    router.get(
        route('nelayan.pendapatan.index'),
        {
            start_date: form.start_date || undefined,
            end_date: form.end_date || undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const reset = () => {
    form.start_date = '';
    form.end_date = '';
    terapkan();
};

// Tombol cepat periode (ASUMSI: acuan tanggal pesanan dibuat).
const fmt = (d) => {
    const z = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())}`;
};

const pilihCepat = (jenis) => {
    const today = new Date();
    if (jenis === 'hari') {
        form.start_date = form.end_date = fmt(today);
    } else if (jenis === '7hari') {
        const s = new Date();
        s.setDate(today.getDate() - 6);
        form.start_date = fmt(s);
        form.end_date = fmt(today);
    } else if (jenis === 'bulan') {
        form.start_date = fmt(new Date(today.getFullYear(), today.getMonth(), 1));
        form.end_date = fmt(today);
    }
    terapkan();
};
</script>

<template>
    <Head title="Pendapatan Saya" />

    <NelayanLayout activeMenu="pendapatan">
        <div class="min-h-screen bg-[#F6F4F0] p-6 sm:p-9 lg:p-10 font-sans">
            <!-- Header Section -->
            <div class="flex flex-col gap-4 border-b border-[#E4E0D8] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <span class="text-[9px] font-extrabold tracking-[1.2px] text-[#C2410C] uppercase">
                        LAPORAN KEUANGAN
                    </span>
                    <h1 class="mt-1 text-[26px] sm:text-[28px] font-extrabold tracking-[-0.6px] text-[#14282B]">
                        Pendapatan Saya
                    </h1>
                    <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                        Rincian pendapatan dari hasil tangkapan yang sudah laku terjual.
                    </p>
                </div>

                <Link
                    :href="route('nelayan.penarikan.index')"
                    class="inline-flex h-[42px] items-center justify-center rounded-xl bg-[#C2410C] px-4 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-[#A93809]"
                >
                    Ajukan Penarikan Saldo
                </Link>
            </div>

            <div class="mt-6 space-y-6">
                <!-- Filter periode -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <form
                        class="flex flex-wrap items-end gap-3"
                        @submit.prevent="terapkan"
                    >
                        <div>
                            <label class="block text-[11px] font-semibold text-[#4A5F62]" for="start_date">Dari tanggal</label>
                            <input
                                id="start_date"
                                v-model="form.start_date"
                                type="date"
                                class="mt-1 h-9 rounded-lg border border-[#E4E0D8] bg-[#FBFAF8] px-3 text-[11px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:ring-0"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#4A5F62]" for="end_date">Sampai tanggal</label>
                            <input
                                id="end_date"
                                v-model="form.end_date"
                                type="date"
                                :min="form.start_date || undefined"
                                class="mt-1 h-9 rounded-lg border border-[#E4E0D8] bg-[#FBFAF8] px-3 text-[11px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:ring-0"
                            />
                        </div>
                        <button
                            type="submit"
                            class="h-9 rounded-lg bg-[#0F2F33] px-4 text-[11px] font-bold text-white hover:bg-[#1a4449] transition shadow-sm"
                        >
                            Terapkan
                        </button>
                        <button
                            v-if="adaFilter"
                            type="button"
                            class="h-9 rounded-lg border border-[#E4E0D8] bg-white px-4 text-[11px] font-bold text-[#4A5F62] hover:bg-gray-50 transition"
                            @click="reset"
                        >
                            Reset
                        </button>

                        <div class="ml-auto flex flex-wrap gap-2">
                            <button type="button" class="rounded-lg border border-[#E4E0D8] bg-white px-3 py-1.5 text-[10px] font-bold text-[#4A5F62] hover:border-[#0F2F33] hover:text-[#0F2F33] transition" @click="pilihCepat('hari')">Hari ini</button>
                            <button type="button" class="rounded-lg border border-[#E4E0D8] bg-white px-3 py-1.5 text-[10px] font-bold text-[#4A5F62] hover:border-[#0F2F33] hover:text-[#0F2F33] transition" @click="pilihCepat('7hari')">7 hari</button>
                            <button type="button" class="rounded-lg border border-[#E4E0D8] bg-white px-3 py-1.5 text-[10px] font-bold text-[#4A5F62] hover:border-[#0F2F33] hover:text-[#0F2F33] transition" @click="pilihCepat('bulan')">Bulan ini</button>
                        </div>
                    </form>
                    <p class="mt-3 text-[10px] font-medium text-[#78989B]">
                        Periode dihitung dari tanggal pesanan dibuat. Hanya pesanan yang sudah dibayar yang dihitung.
                        <span v-if="!adaFilter" class="font-bold text-[#4A5F62]">Menampilkan semua periode.</span>
                    </p>
                </div>

                <!-- Total pendapatan (AC 2) -->
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                        <div class="flex items-center justify-between">
                            <p class="text-[11px] font-bold text-[#4A5F62]">Total Pendapatan</p>
                            <span class="rounded-md bg-[#FAE4DA] px-2 py-0.5 text-[9px] font-extrabold text-[#C2410C]">Lunas</span>
                        </div>
                        <p class="mt-2 text-[26px] font-extrabold tracking-tight text-[#14282B]">
                            {{ rupiah(totalPendapatan) }}
                        </p>
                    </div>
                    <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                        <div class="flex items-center justify-between">
                            <p class="text-[11px] font-bold text-[#4A5F62]">Total Tangkapan Terjual</p>
                            <span class="rounded-md bg-[#DCE9E9] px-2 py-0.5 text-[9px] font-extrabold text-[#0F2F33]">Terkonfirmasi</span>
                        </div>
                        <p class="mt-2 text-[26px] font-extrabold tracking-tight text-[#14282B]">
                            {{ kg(totalTerjualKg) }} Kg
                        </p>
                    </div>
                </div>

                <!-- Rincian per hasil tangkapan (AC 1) -->
                <div class="overflow-hidden rounded-[18px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <!-- Pesan kosong (AC 3) -->
                    <div
                        v-if="rincian.length === 0"
                        class="p-10 text-center text-[#78989B]"
                    >
                        <p class="text-[13px] font-bold text-[#14282B]">
                            Belum ada tangkapan yang terjual
                        </p>
                        <p class="mt-1 text-[11px]">
                            {{
                                adaFilter
                                    ? 'Tidak ada pesanan lunas pada periode yang dipilih.'
                                    : 'Pendapatan akan muncul di sini setelah ada pesanan yang lunas.'
                            }}
                        </p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-[11px]">
                            <thead class="border-b border-[#E4E0D8] bg-[#FBFAF8] text-[#78989B] font-extrabold uppercase tracking-[0.5px]">
                                <tr>
                                    <th class="px-5 py-3.5">Hasil Tangkapan</th>
                                    <th class="px-5 py-3.5">Tgl Tangkap</th>
                                    <th class="px-5 py-3.5 text-right">Berat Tangkap</th>
                                    <th class="px-5 py-3.5 text-right">Terjual</th>
                                    <th class="px-5 py-3.5 text-right">Pesanan</th>
                                    <th class="px-5 py-3.5 text-right">Harga / Kg</th>
                                    <th class="px-5 py-3.5 text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E4E0D8] font-medium text-[#14282B]">
                                <tr
                                    v-for="row in rincian"
                                    :key="row.id"
                                    class="hover:bg-[#FAF9F7] transition"
                                >
                                    <td class="px-5 py-3.5 font-bold text-[#0F2F33]">{{ row.spesies }}</td>
                                    <td class="px-5 py-3.5 text-[#4A5F62]">{{ tanggal(row.tanggal_tangkap) }}</td>
                                    <td class="px-5 py-3.5 text-right text-[#4A5F62]">{{ kg(row.berat_tangkap_kg) }} Kg</td>
                                    <td class="px-5 py-3.5 text-right font-bold text-[#0F2F33]">{{ kg(row.jumlah_terjual_kg) }} Kg</td>
                                    <td class="px-5 py-3.5 text-right text-[#4A5F62]">{{ row.jumlah_pesanan }}x</td>
                                    <td class="px-5 py-3.5 text-right text-[#4A5F62]">{{ rupiah(row.harga_per_kg) }}</td>
                                    <td class="px-5 py-3.5 text-right font-extrabold text-[#C2410C]">
                                        {{ rupiah(row.pendapatan) }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t-2 border-[#E4E0D8] bg-[#FAF9F7] font-extrabold">
                                <tr>
                                    <td colspan="6" class="px-5 py-4 text-right text-[#4A5F62]">TOTAL PENDAPATAN</td>
                                    <td class="px-5 py-4 text-right text-[14px] text-[#C2410C]">{{ rupiah(totalPendapatan) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </NelayanLayout>
</template>