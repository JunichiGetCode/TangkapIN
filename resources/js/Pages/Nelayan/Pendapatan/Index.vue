<script setup>
import { computed, reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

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

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Pendapatan Saya
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Filter periode -->
                <div class="bg-white p-4 shadow-sm sm:rounded-lg">
                    <form
                        class="flex flex-wrap items-end gap-3"
                        @submit.prevent="terapkan"
                    >
                        <div>
                            <label class="block text-sm text-gray-600" for="start_date">Dari tanggal</label>
                            <input
                                id="start_date"
                                v-model="form.start_date"
                                type="date"
                                class="mt-1 rounded-md border-gray-300 text-sm shadow-sm"
                            />
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600" for="end_date">Sampai tanggal</label>
                            <input
                                id="end_date"
                                v-model="form.end_date"
                                type="date"
                                :min="form.start_date || undefined"
                                class="mt-1 rounded-md border-gray-300 text-sm shadow-sm"
                            />
                        </div>
                        <button
                            type="submit"
                            class="rounded-md bg-sky-700 px-4 py-2 text-sm font-medium text-white hover:bg-sky-800"
                        >
                            Terapkan
                        </button>
                        <button
                            v-if="adaFilter"
                            type="button"
                            class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                            @click="reset"
                        >
                            Reset
                        </button>

                        <div class="ml-auto flex flex-wrap gap-2">
                            <button type="button" class="rounded-full border px-3 py-1 text-xs text-gray-700 hover:bg-gray-50" @click="pilihCepat('hari')">Hari ini</button>
                            <button type="button" class="rounded-full border px-3 py-1 text-xs text-gray-700 hover:bg-gray-50" @click="pilihCepat('7hari')">7 hari</button>
                            <button type="button" class="rounded-full border px-3 py-1 text-xs text-gray-700 hover:bg-gray-50" @click="pilihCepat('bulan')">Bulan ini</button>
                        </div>
                    </form>
                    <p class="mt-3 text-xs text-gray-500">
                        Periode dihitung dari tanggal pesanan dibuat. Hanya pesanan yang sudah dibayar yang dihitung.
                        <span v-if="!adaFilter">Menampilkan semua periode.</span>
                    </p>
                </div>

                <!-- Total pendapatan (AC 2) -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="bg-white p-5 shadow-sm sm:rounded-lg">
                        <p class="text-sm text-gray-500">Total pendapatan</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900">
                            {{ rupiah(totalPendapatan) }}
                        </p>
                    </div>
                    <div class="bg-white p-5 shadow-sm sm:rounded-lg">
                        <p class="text-sm text-gray-500">Total tangkapan terjual</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900">
                            {{ kg(totalTerjualKg) }} kg
                        </p>
                    </div>
                </div>

                <!-- Rincian per hasil tangkapan (AC 1) -->
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <!-- Pesan kosong (AC 3) -->
                    <div
                        v-if="rincian.length === 0"
                        class="p-10 text-center text-gray-500"
                    >
                        <p class="text-base font-medium text-gray-700">
                            Belum ada tangkapan yang terjual
                        </p>
                        <p class="mt-1 text-sm">
                            {{
                                adaFilter
                                    ? 'Tidak ada pesanan lunas pada periode yang dipilih.'
                                    : 'Pendapatan akan muncul di sini setelah ada pesanan yang lunas.'
                            }}
                        </p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th class="px-4 py-3">Hasil tangkapan</th>
                                    <th class="px-4 py-3">Tgl tangkap</th>
                                    <th class="px-4 py-3 text-right">Berat tangkap</th>
                                    <th class="px-4 py-3 text-right">Terjual</th>
                                    <th class="px-4 py-3 text-right">Pesanan</th>
                                    <th class="px-4 py-3 text-right">Harga/kg</th>
                                    <th class="px-4 py-3 text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="row in rincian" :key="row.id">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ row.spesies }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ tanggal(row.tanggal_tangkap) }}</td>
                                    <td class="px-4 py-3 text-right text-gray-600">{{ kg(row.berat_tangkap_kg) }} kg</td>
                                    <td class="px-4 py-3 text-right text-gray-600">{{ kg(row.jumlah_terjual_kg) }} kg</td>
                                    <td class="px-4 py-3 text-right text-gray-600">{{ row.jumlah_pesanan }}</td>
                                    <td class="px-4 py-3 text-right text-gray-600">{{ rupiah(row.harga_per_kg) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ rupiah(row.pendapatan) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="6" class="px-4 py-3 text-right font-medium text-gray-700">Total</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ rupiah(totalPendapatan) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>