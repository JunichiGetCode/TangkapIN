<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    productId: {
        type: [String, Number],
        required: true,
    },
    speciesName: {
        type: String,
        required: true,
    },
    availableStockKg: {
        type: Number,
        required: true,
    },
    currentCartQtyKg: {
        type: Number,
        default: 0,
    },
});

const quantityKg = ref('1');
const errorMessage = ref(null);
const successMessage = ref(null);
const submitting = ref(false);

const outOfStock = computed(() => Number(props.availableStockKg) <= 0);

const handleAddToCart = () => {
    errorMessage.value = null;
    successMessage.value = null;

    const qty = Number(quantityKg.value);
    if (!Number.isFinite(qty) || qty <= 0) {
        errorMessage.value = 'Masukkan kuantitas (kg) lebih dari 0.';
        return;
    }

    if (Number(props.currentCartQtyKg) + qty > Number(props.availableStockKg)) {
        errorMessage.value = `Stok ${props.speciesName} tidak mencukupi (tersedia ${props.availableStockKg} kg, sudah di keranjang ${props.currentCartQtyKg} kg).`;
        return;
    }

    submitting.value = true;
    router.post(
        '/cart/items',
        {
            product_id: props.productId,
            quantity_kg: qty,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                successMessage.value = `Berhasil menambahkan ${qty} kg ${props.speciesName} ke keranjang.`;
                quantityKg.value = '1';
            },
            onError: (errors) => {
                errorMessage.value = errors?.cart || errors?.quantity_kg || 'Gagal menambahkan produk ke keranjang.';
            },
            onFinish: () => {
                submitting.value = false;
            },
        }
    );
};
</script>

<template>
    <div class="space-y-2.5">
        <form @submit.prevent="handleAddToCart" class="flex items-center gap-2">
            <div class="flex items-center rounded-[12px] border border-[#E4E0D8] bg-[#FBFAF8] px-3 py-2 focus-within:border-[#0F2F33] focus-within:bg-white">
                <input
                    type="number"
                    step="0.1"
                    min="0.1"
                    :max="availableStockKg > 0 ? availableStockKg : undefined"
                    :disabled="outOfStock || submitting"
                    v-model="quantityKg"
                    :aria-label="`Kuantitas kg untuk ${speciesName}`"
                    class="w-16 border-0 bg-transparent p-0 text-[12px] font-semibold text-[#14282B] focus:outline-none focus:ring-0 disabled:text-[#86A4A6]"
                />
                <span class="ml-1 text-[11px] font-medium text-[#4A5F62]">kg</span>
            </div>

            <button
                type="submit"
                :disabled="outOfStock || submitting"
                class="flex-1 rounded-[12px] bg-[#C2410C] px-4 py-2.5 text-[12px] font-semibold text-white shadow-[0px_6px_16px_rgba(7,27,29,0.16)] transition hover:bg-[#a63709] disabled:cursor-not-allowed disabled:bg-[#E4E0D8] disabled:text-[#86A4A6] disabled:shadow-none"
            >
                {{ outOfStock ? 'Stok Habis' : submitting ? 'Menambah...' : 'Tambah ke Keranjang' }}
            </button>
        </form>

        <p v-if="currentCartQtyKg > 0" class="text-[11px] text-[#4A5F62]">
            Di keranjang: <span class="font-bold text-[#14282B]">{{ currentCartQtyKg }} kg</span>
            <span class="text-[#86A4A6]">/ {{ availableStockKg }} kg</span>
        </p>

        <div
            v-if="errorMessage"
            role="alert"
            class="rounded-[12px] border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-medium text-red-700"
        >
            {{ errorMessage }}
        </div>

        <div
            v-if="successMessage"
            role="status"
            class="rounded-[12px] border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-medium text-emerald-800"
        >
            {{ successMessage }}
        </div>
    </div>
</template>