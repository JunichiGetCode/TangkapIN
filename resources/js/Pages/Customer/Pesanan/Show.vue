<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
});

// Status aktif yang ditampilkan (default: status asli real-time dari database; bisa dipratinjau via tombol Pratinjau Frame)
const previewStatus = ref(null);
let statusPollInterval = null;
let searchDebounce = null;

// Jika status asli di database berubah (misal Webhook Midtrans -> 'lunas' atau Admin -> 'dikirim'), otomatis tampilkan status terbaru
watch(
    () => props.order.status,
    () => {
        previewStatus.value = null;
    }
);

const effectiveStatus = computed(() => previewStatus.value || props.order.status);
const isPreviewingFrame = computed(
    () => previewStatus.value !== null && previewStatus.value !== props.order.status
);

const previewFrames = [
    { key: 'menunggu_pembayaran', label: 'Menunggu Pembayaran' },
    { key: 'lunas', label: 'Lunas' },
    { key: 'dikirim', label: 'Dikirim' },
];

const selectPreviewFrame = (statusKey) => {
    previewStatus.value = statusKey === props.order.status ? null : statusKey;
};

const statusLabelMap = {
    menunggu_pembayaran: 'Menunggu Pembayaran',
    lunas: 'Lunas',
    dikirim: 'Dikirim',
    batal: 'Dibatalkan',
};

const activeStatusLabel = computed(
    () => statusLabelMap[effectiveStatus.value] || props.order.status_label
);

const statusPillStyle = (status) => {
    switch (status) {
        case 'menunggu_pembayaran':
            return 'bg-[#F6E6B8] text-[#5A4300]';
        case 'lunas':
            return 'bg-[#D3F0DC] text-[#14532D]';
        case 'dikirim':
            return 'bg-[#DBEAFE] text-[#1C398E]';
        case 'batal':
            return 'bg-[#F8D7D3] text-[#7A1F14]';
        default:
            return 'bg-[#F3F2EE] text-[#4A5F62]';
    }
};

// Stepper 3 tahap sesuai MockUp Customer Detail & Status Pesanan
const stepIndex = computed(() => {
    switch (effectiveStatus.value) {
        case 'menunggu_pembayaran':
            return 0;
        case 'lunas':
            return 1;
        case 'dikirim':
            return 2;
        default:
            return -1;
    }
});

const progressWidth = computed(() => {
    if (stepIndex.value <= 0) return '0%';
    if (stepIndex.value === 1) return '50%';
    return '100%';
});

const steps = computed(() => {
    const idx = stepIndex.value;
    const resolveState = (i) => {
        if (idx < 0) return 'cancelled';
        if (i < idx) return 'completed';
        if (i === idx) return 'current';
        return 'upcoming';
    };

    const resolveSublabel = (state) => {
        if (state === 'completed') return 'Selesai';
        if (state === 'current') return 'Status saat ini';
        if (state === 'cancelled') return 'Dibatalkan';
        return 'Menunggu';
    };

    return [
        {
            key: 'menunggu_pembayaran',
            label: 'Menunggu Pembayaran',
            state: resolveState(0),
            sublabel: resolveSublabel(resolveState(0)),
        },
        {
            key: 'lunas',
            label: 'Lunas',
            state: resolveState(1),
            sublabel: resolveSublabel(resolveState(1)),
        },
        {
            key: 'dikirim',
            label: 'Dikirim',
            state: resolveState(2),
            sublabel: resolveSublabel(resolveState(2)),
        },
    ];
});

const shippingDetails = computed(() => {
    if (props.order.shipping_details) {
        return props.order.shipping_details;
    }
    return {
        recipient_name: props.order.customer_name || '-',
        recipient_phone: '-',
        address: props.order.shipping_address || '-',
        notes: null,
    };
});

// Header search langsung menuju Riwayat Pesanan terfilter
const handleHeaderSearch = (value) => {
    clearTimeout(searchDebounce);
    const trimmed = (value || '').trim();
    if (!trimmed) return;
    searchDebounce = setTimeout(() => {
        router.get(route('customer.pesanan'), { search: trimmed });
    }, 450);
};

// US-32 AC 3: Polling status otomatis setiap 10 detik untuk pembaruan real-time (Webhook Midtrans / Admin Dikirim)
onMounted(() => {
    statusPollInterval = setInterval(() => {
        if (document.visibilityState === 'visible') {
            router.reload({
                only: ['order', 'notifications'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 10000);
});

onUnmounted(() => {
    if (searchDebounce) clearTimeout(searchDebounce);
    if (statusPollInterval) clearInterval(statusPollInterval);
});
</script>

<template>
    <Head :title="`Detail Pesanan ${order.order_code} - TangkapIN`" />

    <CustomerLayout
        activeMenu="pesanan"
        searchPlaceholder="Cari pesanan ..."
        @search="handleHeaderSearch"
    >
        <div class="mx-auto max-w-[1280px]">
            <!-- Back Button: Kembali ke Riwayat Pesanan -->
            <div>
                <Link
                    :href="route('customer.pesanan')"
                    class="inline-flex h-11 items-center gap-2 text-[10px] font-semibold tracking-[0.12px] text-[#C2410C] transition hover:opacity-80"
                >
                    <svg
                        class="h-[17px] w-[17px]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        viewBox="0 0 24 24"
                    >
                        <polyline points="15 18 9 12 15 6" />
                    </svg>
                    <span>Kembali ke Riwayat Pesanan</span>
                </Link>
            </div>

            <!-- Page Heading + Pratinjau Frame Controls -->
            <div class="flex flex-col justify-between gap-4 pt-2 md:flex-row md:items-end">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.37px] text-[#4A5F62]">
                        Detail Pesanan
                    </p>
                    <h1 class="mt-1 text-[28px] font-bold leading-[42px] tracking-[-0.32px] text-[#09090B]">
                        {{ order.order_code }}
                    </h1>
                    <p class="mt-1 text-[12px] leading-4 text-[#4A5F62]">
                        Dibuat pada {{ order.created_at_formatted }}
                    </p>
                </div>

                <!-- Pratinjau Frame Pills (sesuai MockUp Customer Detail & Status Pesanan) -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="pr-1 text-[8px] font-semibold uppercase tracking-[0.61px] text-[#4A5F62]">
                        Pratinjau frame
                    </span>
                    <button
                        v-for="frame in previewFrames"
                        :key="frame.key"
                        type="button"
                        @click="selectPreviewFrame(frame.key)"
                        class="inline-flex h-[30px] items-center justify-center rounded-full border px-2.5 text-[10px] font-semibold tracking-[0.12px] transition"
                        :class="
                            effectiveStatus === frame.key
                                ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:border-[#0F2F33]/40 hover:text-[#14282B]'
                        "
                    >
                        {{ frame.label }}
                    </button>
                </div>
            </div>

            <!-- Banner kecil bila sedang pratinjau status lain -->
            <div
                v-if="isPreviewingFrame"
                class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] px-4 py-2.5 text-[11px] text-[#4A5F62]"
            >
                <span>
                    Menampilkan pratinjau tampilan status
                    <strong class="text-[#09090B]">{{ activeStatusLabel }}</strong>
                    (status asli pesanan: <strong class="text-[#0F2F33]">{{ order.status_label }}</strong>).
                </span>
                <button
                    type="button"
                    @click="previewStatus = null"
                    class="font-bold text-[#C2410C] hover:underline"
                >
                    Kembali ke status asli
                </button>
            </div>

            <!-- ═══════════════════════════════════════════════════════════════ -->
            <!-- SECTION 1: Status Pesanan (Horizontal 3-Step Progress Stepper) -->
            <!-- ═══════════════════════════════════════════════════════════════ -->
            <section class="mt-5 rounded-[19.2px] border border-[#E4E0D8] bg-white px-6 py-6 shadow-[0px_3px_12px_rgba(38,57,59,0.04)] sm:px-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[19px] font-bold leading-7 tracking-[-0.45px] text-[#09090B]">
                            Status Pesanan
                        </h2>
                        <p class="mt-1 text-[12px] leading-4 text-[#4A5F62]">
                            Perkembangan pesanan Anda saat ini.
                        </p>
                    </div>

                    <!-- Active Status Pill -->
                    <span
                        class="inline-flex h-7 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-[10px] font-semibold tracking-[0.12px]"
                        :class="statusPillStyle(effectiveStatus)"
                    >
                        <svg
                            v-if="effectiveStatus === 'menunggu_pembayaran'"
                            class="h-[13px] w-[13px] shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            viewBox="0 0 24 24"
                        >
                            <circle cx="12" cy="12" r="9" />
                            <polyline points="12 7 12 12 15 14" />
                        </svg>
                        <svg
                            v-else-if="effectiveStatus === 'lunas'"
                            class="h-[13px] w-[13px] shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                        <svg
                            v-else-if="effectiveStatus === 'dikirim'"
                            class="h-[13px] w-[13px] shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            viewBox="0 0 24 24"
                        >
                            <rect x="1" y="4" width="15" height="12" rx="1" />
                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                            <circle cx="5.5" cy="18.5" r="2" />
                            <circle cx="18.5" cy="18.5" r="2" />
                        </svg>
                        <svg
                            v-else
                            class="h-[13px] w-[13px] shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            viewBox="0 0 24 24"
                        >
                            <circle cx="12" cy="12" r="9" />
                            <line x1="15" y1="9" x2="9" y2="15" />
                            <line x1="9" y1="9" x2="15" y2="15" />
                        </svg>
                        <span>{{ activeStatusLabel }}</span>
                    </span>
                </div>

                <!-- Stepper Track & 3 Steps -->
                <div class="relative mt-6">
                    <!-- Background Connecting Line (center of step 1 to center of step 3) -->
                    <div
                        class="pointer-events-none absolute top-5 right-[16.666%] left-[16.666%] h-[2px] bg-[#E4E0D8]"
                    >
                        <div
                            class="h-full bg-[#C2410C] transition-all duration-300"
                            :style="{ width: progressWidth }"
                        ></div>
                    </div>

                    <div class="relative grid grid-cols-3 gap-2">
                        <div
                            v-for="step in steps"
                            :key="step.key"
                            class="flex flex-col items-center text-center"
                        >
                            <!-- Step Circle -->
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-full border transition-all duration-200"
                                :class="{
                                    'border-[#C2410C] bg-[#C2410C] text-white shadow-[0px_4px_12px_rgba(194,65,12,0.22)]':
                                        step.state === 'current',
                                    'border-[#0F2F33] bg-[#0F2F33] text-white':
                                        step.state === 'completed',
                                    'border-[#E4E0D8] bg-white text-[#4A5F62]':
                                        step.state === 'upcoming' || step.state === 'cancelled',
                                }"
                            >
                                <!-- Step 1: Clock -->
                                <svg
                                    v-if="step.key === 'menunggu_pembayaran'"
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <circle cx="12" cy="12" r="9" />
                                    <polyline points="12 7 12 12 15 14" />
                                </svg>

                                <!-- Step 2: Check -->
                                <svg
                                    v-else-if="step.key === 'lunas'"
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    viewBox="0 0 24 24"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>

                                <!-- Step 3: Truck -->
                                <svg
                                    v-else
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <rect x="1" y="4" width="15" height="12" rx="1" />
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                                    <circle cx="5.5" cy="18.5" r="2" />
                                    <circle cx="18.5" cy="18.5" r="2" />
                                </svg>
                            </div>

                            <!-- Step Title -->
                            <p
                                class="mt-2 max-w-[120px] text-[10px] font-bold leading-4 tracking-[0.12px]"
                                :class="{
                                    'text-[#C2410C]': step.state === 'current',
                                    'text-[#09090B]': step.state === 'completed',
                                    'text-[#4A5F62]': step.state === 'upcoming' || step.state === 'cancelled',
                                }"
                            >
                                {{ step.label }}
                            </p>

                            <!-- Step Sublabel -->
                            <span class="mt-1 text-[8px] leading-3 tracking-[0.21px] text-[#4A5F62]">
                                {{ step.sublabel }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════════════════ -->
            <!-- SECTION 2: 2-Column Grid (Daftar Produk + Alamat & Pembayaran) -->
            <!-- ═══════════════════════════════════════════════════════════════ -->
            <div class="mt-4 grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
                <!-- LEFT: Daftar Produk -->
                <section class="overflow-hidden rounded-[19.2px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.04)] lg:col-span-8">
                    <div class="p-6">
                        <h2 class="text-[19px] font-bold leading-7 tracking-[-0.45px] text-[#09090B]">
                            Daftar Produk
                        </h2>
                        <p class="mt-1 text-[12px] leading-4 text-[#4A5F62]">
                            Rincian hasil laut dalam pesanan ini.
                        </p>
                    </div>

                    <!-- Product Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[540px] text-left">
                            <thead>
                                <tr class="bg-[#F3F2EE] text-[10px] font-semibold uppercase tracking-[0.42px] text-[#4A5F62]">
                                    <th class="h-11 px-[18px]">Produk</th>
                                    <th class="h-11 px-[18px]">Jumlah</th>
                                    <th class="h-11 px-[18px]">Harga/Kg</th>
                                    <th class="h-11 px-[18px] text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in order.items"
                                    :key="item.order_item_id"
                                    class="border-t border-[#E4E0D8]"
                                >
                                    <td class="h-[66px] px-[18px]">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[12px] bg-[#E4EDED] text-[10px] font-bold tracking-[0.12px] text-[#0F2F33]">
                                                {{ item.initials }}
                                            </div>
                                            <span class="text-[12px] font-bold leading-[18px] text-[#14282B]">
                                                {{ item.species_name }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="h-[66px] whitespace-nowrap px-[18px] text-[12px] leading-[18px] text-[#4A5F62]">
                                        {{ item.quantity_formatted }}
                                    </td>
                                    <td class="h-[66px] whitespace-nowrap px-[18px] text-[12px] leading-[18px] text-[#4A5F62]">
                                        {{ item.price_per_kg_formatted }}
                                    </td>
                                    <td class="h-[66px] whitespace-nowrap px-[18px] text-right text-[12px] font-bold leading-[18px] text-[#14282B]">
                                        {{ item.subtotal_formatted }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary Block Aligned Right (max-w-384px) -->
                    <div class="flex justify-end border-t border-[#E4E0D8]">
                        <div class="w-full space-y-3 p-6 sm:max-w-[384px]">
                            <div class="flex items-center justify-between text-[12px] leading-4">
                                <span class="text-[#4A5F62]">Subtotal produk</span>
                                <span class="font-bold text-[#14282B]">
                                    {{ order.subtotal_produk_formatted }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-[12px] leading-4">
                                <span class="text-[#4A5F62]">Biaya pengiriman</span>
                                <span class="font-bold text-[#14282B]">
                                    {{ order.shipping_fee > 0 ? order.shipping_fee_formatted : 'Rp0' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between border-t border-[#E4E0D8] pt-3">
                                <span class="text-[14px] font-bold leading-5 tracking-[-0.15px] text-[#09090B]">
                                    Total
                                </span>
                                <span class="text-[16px] font-bold leading-6 tracking-[-0.31px] text-[#C2410C]">
                                    {{ order.total_formatted }}
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- RIGHT: Alamat Pengiriman & Informasi Pembayaran -->
                <div class="space-y-4 lg:col-span-4">
                    <!-- Card 1: Alamat Pengiriman -->
                    <section class="rounded-[19.2px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.04)]">
                        <h2 class="text-[19px] font-bold leading-7 tracking-[-0.45px] text-[#09090B]">
                            Alamat Pengiriman
                        </h2>

                        <div class="mt-5 space-y-4">
                            <!-- Penerima -->
                            <div class="flex items-start gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[#E4EDED] text-[#0F2F33]">
                                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                        Penerima
                                    </p>
                                    <p class="mt-1 text-[12px] font-bold leading-4 text-[#09090B]">
                                        {{ shippingDetails.recipient_name }}
                                    </p>
                                </div>
                            </div>

                            <!-- Telepon -->
                            <div class="flex items-start gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[#E4EDED] text-[#0F2F33]">
                                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"
                                        />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                        Telepon
                                    </p>
                                    <p class="mt-1 text-[12px] font-bold leading-4 text-[#09090B]">
                                        {{ shippingDetails.recipient_phone }}
                                    </p>
                                </div>
                            </div>

                            <!-- Alamat Lengkap -->
                            <div class="flex items-start gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[#E4EDED] text-[#0F2F33]">
                                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                        <circle cx="12" cy="10" r="3" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                        Alamat Lengkap
                                    </p>
                                    <p class="mt-1 text-[12px] font-bold leading-5 text-[#09090B]">
                                        {{ shippingDetails.address }}
                                    </p>
                                    <p
                                        v-if="shippingDetails.notes"
                                        class="mt-1 text-[10px] leading-4 text-[#4A5F62]"
                                    >
                                        Catatan: {{ shippingDetails.notes }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Card 2: Informasi Pembayaran -->
                    <section class="rounded-[19.2px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.04)]">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-[19px] font-bold leading-7 tracking-[-0.45px] text-[#09090B]">
                                Informasi Pembayaran
                            </h2>

                            <span
                                class="inline-flex min-h-[28px] shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-semibold leading-tight tracking-[0.12px]"
                                :class="statusPillStyle(effectiveStatus)"
                            >
                                <svg
                                    v-if="effectiveStatus === 'menunggu_pembayaran'"
                                    class="h-3 w-3 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    viewBox="0 0 24 24"
                                >
                                    <circle cx="12" cy="12" r="9" />
                                    <polyline points="12 7 12 12 15 14" />
                                </svg>
                                <svg
                                    v-else-if="effectiveStatus === 'lunas'"
                                    class="h-3 w-3 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    viewBox="0 0 24 24"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                <svg
                                    v-else-if="effectiveStatus === 'dikirim'"
                                    class="h-3 w-3 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    viewBox="0 0 24 24"
                                >
                                    <rect x="1" y="4" width="15" height="12" rx="1" />
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                                    <circle cx="5.5" cy="18.5" r="2" />
                                    <circle cx="18.5" cy="18.5" r="2" />
                                </svg>
                                <span>{{ activeStatusLabel }}</span>
                            </span>
                        </div>

                        <!-- Payment Box (#F6F4F0 rounded-2xl) -->
                        <div class="mt-5 rounded-2xl bg-[#F6F4F0] p-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[#0F2F33] text-white">
                                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] uppercase tracking-[0.37px] text-[#4A5F62]">
                                        Metode Pembayaran
                                    </p>
                                    <p class="mt-0.5 text-[12px] font-bold leading-4 text-[#09090B]">
                                        {{ order.payment_method_label || 'Midtrans' }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 space-y-2.5 border-t border-[#E4E0D8] pt-3">
                                <div class="flex items-center justify-between gap-2 text-[12px]">
                                    <span class="text-[#4A5F62]">Nomor invoice</span>
                                    <span class="font-bold text-[#09090B]">
                                        {{ order.invoice_number }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-2 text-[12px]">
                                    <span class="text-[#4A5F62]">Total tagihan</span>
                                    <span class="text-[14px] font-bold tracking-[-0.15px] text-[#C2410C]">
                                        {{ order.total_formatted }}
                                    </span>
                                </div>

                                <div
                                    v-if="order.payment?.updated_at_formatted && order.payment.updated_at_formatted !== '-' && effectiveStatus !== 'menunggu_pembayaran'"
                                    class="flex items-center justify-between gap-2 text-[11px]"
                                >
                                    <span class="text-[#4A5F62]">Terverifikasi</span>
                                    <span class="font-semibold text-[#14532D]">
                                        {{ order.payment.updated_at_formatted }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Contextual Action / Status Notice -->
                        <div v-if="effectiveStatus === 'menunggu_pembayaran'" class="mt-4">
                            <p class="text-[10px] leading-5 tracking-[0.12px] text-[#4A5F62]">
                                Selesaikan pembayaran agar stok produk tetap disimpan untuk pesanan Anda.
                            </p>
                            <Link
                                :href="route('customer.checkout', { order: order.order_id })"
                                class="mt-4 inline-flex h-12 w-full items-center justify-center gap-2 rounded-full bg-[#C2410C] px-5 text-[12px] font-bold text-white shadow-[0px_8px_18px_rgba(194,65,12,0.16)] transition hover:bg-[#a83709] active:scale-[0.98]"
                            >
                                <span>Bayar Sekarang</span>
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <polyline points="9 18 15 12 9 6" />
                                </svg>
                            </Link>
                        </div>

                        <div
                            v-else-if="effectiveStatus === 'lunas'"
                            class="mt-4 rounded-2xl border border-[#94C5A1] bg-[#E4F5E9] p-3.5 text-[11px] leading-relaxed text-[#14532D]"
                        >
                            <p class="font-bold">Pembayaran Terverifikasi</p>
                            <p class="mt-0.5 text-[10px] text-[#42664D]">
                                Pembayaran Anda sudah lunas melalui Midtrans. Tim logistik TangkapIN sedang mengemas hasil laut untuk segera dikirim.
                            </p>
                        </div>

                        <div
                            v-else-if="effectiveStatus === 'dikirim'"
                            class="mt-4 rounded-2xl border border-[#BFDBFE] bg-[#DBEAFE]/70 p-3.5 text-[11px] leading-relaxed text-[#1C398E]"
                        >
                            <p class="font-bold">Pesanan Sedang Dikirim</p>
                            <p class="mt-0.5 text-[10px] text-[#1E3A5F]">
                                Pesanan Anda telah dikirim oleh tim logistik TangkapIN menuju alamat pengiriman di atas.
                            </p>
                        </div>

                        <div
                            v-else
                            class="mt-4 space-y-2.5"
                        >
                            <div class="rounded-2xl border border-[#E5AAA2] bg-[#F8D7D3] p-3.5 text-[11px] text-[#7A1F14]">
                                <p class="font-bold">Pesanan Dibatalkan</p>
                                <p class="mt-0.5 text-[10px]">
                                    Transaksi tidak terselesaikan sehingga stok produk telah dikembalikan ke etalase.
                                </p>
                            </div>
                            <Link
                                :href="route('customer.checkout', { order: order.order_id })"
                                class="inline-flex h-11 w-full items-center justify-center rounded-full bg-[#C2410C] px-5 text-[11px] font-bold text-white shadow-[0px_8px_18px_rgba(194,65,12,0.16)] transition hover:bg-[#a83709]"
                            >
                                Coba Bayar Ulang
                            </Link>
                            <Link
                                :href="route('customer.katalog')"
                                class="inline-flex h-11 w-full items-center justify-center rounded-full border border-[#0F2F33] bg-white px-5 text-[11px] font-bold text-[#0F2F33] transition hover:bg-[#0F2F33] hover:text-white"
                            >
                                Belanja Lagi di Katalog
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </CustomerLayout>
</template>
