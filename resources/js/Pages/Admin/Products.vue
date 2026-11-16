
<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref, computed } from 'vue';

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
});

const page = usePage();

const showModal = ref(false);
const selectedProduct = ref(null);

const form = useForm({
    price_per_kg: '',
    stock_kg: '',
});

const successMessage = computed(() => page.props.flash?.success);

const formatRupiah = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
};

const openEdit = (product) => {
    if (!product.is_published) return;

    selectedProduct.value = product;

    form.price_per_kg = product.price_per_kg;
    form.stock_kg = product.stock_kg;

    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    selectedProduct.value = null;
    form.reset();
    form.clearErrors();
};

const updateProduct = () => {
    if (!selectedProduct.value) return;

    form.put(route('admin.products.update', selectedProduct.value.product_id), {
        preserveScroll: true,
        onSuccess: () => {
            closeModal();
        },
    });
};
</script>

<template>
    <Head title="Etalase Produk" />

    <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    Etalase Produk
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Kelola harga, stok, dan status publikasi produk.
                </p>
            </div>

            <div
                v-if="successMessage"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ successMessage }}
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="font-semibold text-gray-800">
                        Daftar Produk
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Daftar seluruh produk yang tersedia dalam sistem.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-6 py-4">No.</th>
                                <th class="px-6 py-4">Nama Produk</th>
                                <th class="px-6 py-4">Harga / Kg</th>
                                <th class="px-6 py-4">Stok (Kg)</th>
                                <th class="px-6 py-4">Status Publikasi</th>
                                <th class="px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <tr
                                v-for="(product, index) in products.data"
                                :key="product.product_id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-6 py-4 text-gray-600">
                                    {{ products.from + index }}
                                </td>

                                <td class="px-6 py-4 font-medium text-gray-800">
                                    {{ product.name }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ formatRupiah(product.price_per_kg) }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ product.stock_kg }} Kg
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        v-if="product.is_published"
                                        class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700"
                                    >
                                        Dipublikasikan
                                    </span>

                                    <span
                                        v-else
                                        class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600"
                                    >
                                        Belum Dipublikasikan
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <button
                                        v-if="product.is_published"
                                        @click="openEdit(product)"
                                        class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-medium text-white hover:bg-blue-700"
                                    >
                                        Ubah
                                    </button>

                                    <span
                                        v-else
                                        class="text-xs text-gray-400"
                                    >
                                        Tidak tersedia
                                    </span>
                                </td>
                            </tr>

                            <tr v-if="products.data.length === 0">
                                <td
                                    colspan="6"
                                    class="px-6 py-10 text-center text-gray-500"
                                >
                                    Belum ada data produk.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="products.links && products.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-6 py-4"
                >
                    <p class="text-xs text-gray-500">
                        Menampilkan {{ products.from ?? 0 }} sampai
                        {{ products.to ?? 0 }} dari {{ products.total }} produk
                    </p>

                    <div class="flex flex-wrap gap-1">
                        <template
                            v-for="(link, index) in products.links"
                            :key="index"
                        >
                            <a
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="rounded-md border px-3 py-2 text-xs"
                                :class="link.active
                                    ? 'border-blue-600 bg-blue-600 text-white'
                                    : 'border-gray-200 text-gray-600 hover:bg-gray-50'"
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="rounded-md border border-gray-100 px-3 py-2 text-xs text-gray-300"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Edit Produk -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
        >
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-gray-800">
                        Ubah Produk
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Ubah harga dan stok produk yang dipublikasikan.
                    </p>
                </div>

                <form @submit.prevent="updateProduct" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Nama Produk
                        </label>
                        <input
                            :value="selectedProduct?.name"
                            type="text"
                            disabled
                            class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-500"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Harga per Kg (Rp)
                        </label>
                        <input
                            v-model="form.price_per_kg"
                            type="number"
                            min="0.01"
                            step="0.01"
                            required
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        />
                        <p v-if="form.errors.price_per_kg" class="mt-1 text-xs text-red-600">
                            {{ form.errors.price_per_kg }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Stok (Kg)
                        </label>
                        <input
                            v-model="form.stock_kg"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        />
                        <p v-if="form.errors.stock_kg" class="mt-1 text-xs text-red-600">
                            {{ form.errors.stock_kg }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-3">
                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-600 hover:bg-gray-50"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
