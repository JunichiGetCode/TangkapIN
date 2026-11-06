<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    totalPendapatan: { type: Number, default: 0 },
    filters: { type: Object, default: () => ({}) },
});

const startDate = ref(props.filters.start_date ?? '');
const endDate = ref(props.filters.end_date ?? '');

const rupiah = (n) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n ?? 0);

const terapkan = () => {
    router.get(
        route('nelayan.pendapatan.index'),
        { start_date: startDate.value || undefined, end_date: endDate.value || undefined },
        { preserveState: true, replace: true },
    );
};

const reset = () => {
    startDate.value = '';
    endDate.value = '';
    router.get(route('nelayan.pendapatan.index'));
};
</script>

<template>
    <Head title="Rincian Pendapatan" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Rincian Pendapatan</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
                    <div>
                        <label class="block text-sm text-gray-600">Dari tanggal</label>
                        <input v-model="startDate" type="date" class="rounded border-gray-300" />
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600">Sampai tanggal</label>
                        <input v-model="endDate" type="date" class="rounded border-gray-300" />
                    </div>
                    <button @click="terapkan" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                        Terapkan
                    </button>
                    <button @click="reset" class="rounded border px-4 py-2 text-gray-700 hover:bg-gray-100">
                        Reset
                    </button>
                </div>

                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-sm text-gray-600">Total pendapatan pada periode terpilih</p>
                    <p class="text-2xl font-bold text-green-600">{{ rupiah(totalPendapatan) }}</p>
                </div>

                <div v-if="items.length === 0" class="rounded-lg bg-white p-8 text-center text-gray-500 shadow">
                    Belum ada tangkapan yang terjual.
                </div>

                <div v-else class="overflow-x-auto rounded-lg bg-white shadow">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-3">Tgl Pesanan</th>
                                <th class="px-4 py-3">Tgl Tangkap</th>
                                <th class="px-4 py-3">Spesies</th>
                                <th class="px-4 py-3 text-right">Berat (kg)</th>
                                <th class="px-4 py-3 text-right">Harga/kg</th>
                                <th class="px-4 py-3 text-right">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="item in items" :key="item.id">
                                <td class="px-4 py-3">{{ item.tanggal_pesanan }}</td>
                                <td class="px-4 py-3">{{ item.tanggal_tangkap }}</td>
                                <td class="px-4 py-3">{{ item.spesies }}</td>
                                <td class="px-4 py-3 text-right">{{ item.quantity_kg }}</td>
                                <td class="px-4 py-3 text-right">{{ rupiah(item.harga_per_kg) }}</td>
                                <td class="px-4 py-3 text-right font-medium">{{ rupiah(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>