<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';

const props = defineProps({
    cartItems: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            subtotal_produk: 0,
            shipping_fee: 45000,
            total_weight_kg: 0,
            grand_total: 0,
            item_count: 0,
        }),
    },
    activeOrder: {
        type: Object,
        default: null,
    },
    invoicePreview: {
        type: Object,
        default: () => ({
            invoice_number: 'INV/GTK/2026/0893',
            date_formatted: '-',
            status: 'menunggu_pembayaran',
        }),
    },
    customerDefaults: {
        type: Object,
        default: () => ({
            recipient_name: '',
            phone: '',
            address: '',
            notes: '',
        }),
    },
    midtrans: {
        type: Object,
        default: () => ({
            client_key: '',
            is_production: false,
            has_live_keys: false,
            snap_js_url: 'https://app.sandbox.midtrans.com/snap/snap.js',
        }),
    },
});

// Form Alamat Pengiriman (AC #1)
const form = ref({
    recipient_name: props.customerDefaults.recipient_name || '',
    phone: props.customerDefaults.phone || '0812 3456 7890',
    address: props.customerDefaults.address || 'Jl. Pelabuhan Baru No. 18, Kel. Tanjung Mas, Semarang Utara',
    notes: props.customerDefaults.notes || '',
});

const fieldErrors = ref({});
const isProcessing = ref(false);

// State pesanan aktif setelah checkout dibuat
const currentOrder = ref(props.activeOrder ? { ...props.activeOrder } : null);
const currentSnapToken = ref(props.activeOrder?.snap_token || '');

// State Pratinjau & Error/Notifikasi Dinamis (Normal | Stok Tidak Cukup | Pembayaran Gagal | Lunas)
const previewState = ref('normal'); // 'normal' | 'stock_error' | 'payment_failed'
const stockErrorMessage = ref('');
const paymentFailedMessage = ref('');
const successBannerMessage = ref('');

// Modal Snap Window Midtrans Sandbox (AC #3, #4, #5)
const isSnapModalOpen = ref(false);
const selectedChannelGroup = ref('va'); // 'va' | 'qris' | 'ewallet'
const selectedChannel = ref('bca_va');
const isSimulatingSnap = ref(false);

const paymentChannels = {
    va: [
        { id: 'bca_va', name: 'BCA Virtual Account', code: '8277 0812 3456 7890', badge: 'BCA' },
        { id: 'bri_va', name: 'BRI Virtual Account', code: '8881 0812 3456 7890', badge: 'BRI' },
        { id: 'mandiri_va', name: 'Mandiri Bill Payment', code: '7001 2026 0000 8931', badge: 'MDR' },
        { id: 'bni_va', name: 'BNI Virtual Account', code: '9881 0812 3456 7890', badge: 'BNI' },
    ],
    ewallet: [
        { id: 'gopay', name: 'GoPay / GoPay Later', code: ' Terhubung ke nomor pelanggan', badge: 'GPY' },
        { id: 'shopeepay', name: 'ShopeePay', code: 'Konfirmasi instan aplikasi Shopee', badge: 'SPY' },
        { id: 'dana', name: 'DANA Dompet Digital', code: 'Saldo DANA Sandbox', badge: 'DNA' },
    ],
    qris: [
        { id: 'qris', name: 'QRIS (Semua E-Wallet & Mobile Banking)', code: 'NMID: ID1026008931290', badge: 'QRS' },
    ],
};

// Muat script resmi Midtrans Snap JS apabila live keys tersedia
onMounted(() => {
    if (props.midtrans?.has_live_keys && props.midtrans?.client_key) {
        const existing = document.getElementById('midtrans-snap-script');
        if (!existing) {
            const script = document.createElement('script');
            script.id = 'midtrans-snap-script';
            script.src = props.midtrans.snap_js_url;
            script.setAttribute('data-client-key', props.midtrans.client_key);
            document.head.appendChild(script);
        }
    }
});

// Item belanja aktif
const displayedItems = computed(() => {
    if (currentOrder.value && currentOrder.value.items?.length) {
        return currentOrder.value.items;
    }
    return props.cartItems;
});

const subtotalProduk = computed(() => {
    if (currentOrder.value) return Number(currentOrder.value.subtotal_produk || 0);
    return Number(props.summary.subtotal_produk || 0);
});

const shippingFee = computed(() => {
    if (currentOrder.value) return Number(currentOrder.value.shipping_fee || 0);
    return displayedItems.value.length > 0 ? Number(props.summary.shipping_fee || 45000) : 0;
});

const totalWeightKg = computed(() => {
    if (currentOrder.value) return Number(currentOrder.value.total_weight_kg || 0);
    return Number(props.summary.total_weight_kg || 0);
});

const grandTotal = computed(() => {
    if (currentOrder.value) return Number(currentOrder.value.total_amount || 0);
    return subtotalProduk.value + shippingFee.value;
});

// Status efektif untuk Invoice Ringkas & Banner
const effectiveStatus = computed(() => {
    if (previewState.value === 'payment_failed') {
        return 'batal';
    }
    if (currentOrder.value) {
        return currentOrder.value.status;
    }
    return props.invoicePreview.status || 'menunggu_pembayaran';
});

const invoiceBadge = computed(() => {
    switch (effectiveStatus.value) {
        case 'lunas':
        case 'dikirim':
            return {
                label: 'Pembayaran Lunas',
                bg: 'bg-[#D3F0DC]',
                text: 'text-[#14532D]',
            };
        case 'batal':
            return {
                label: 'Transaksi Gagal / Menunggu Pembayaran',
                bg: 'bg-[#F8D7D3]',
                text: 'text-[#7A1F14]',
            };
        case 'menunggu_pembayaran':
        default:
            return {
                label: 'Menunggu Pembayaran',
                bg: 'bg-[#F6E6B8]',
                text: 'text-[#5A4300]',
            };
    }
});

const invoiceNumber = computed(() => {
    return currentOrder.value?.invoice_number || props.invoicePreview.invoice_number;
});

const invoiceDate = computed(() => {
    return currentOrder.value?.date_formatted || props.invoicePreview.date_formatted;
});

const isStockInsufficientActive = computed(() => {
    return previewState.value === 'stock_error' || Boolean(stockErrorMessage.value);
});

const isPaymentFailedActive = computed(() => {
    return (
        previewState.value === 'payment_failed' ||
        Boolean(paymentFailedMessage.value) ||
        currentOrder.value?.status === 'batal'
    );
});

const isOrderPaid = computed(() => {
    return previewState.value === 'normal' && currentOrder.value?.status === 'lunas';
});

// Tombol Pratinjau State sesuai Mockup Figma
const setPreviewMode = (mode) => {
    previewState.value = mode;
    fieldErrors.value = {};
    successBannerMessage.value = '';

    if (mode === 'normal') {
        stockErrorMessage.value = '';
        paymentFailedMessage.value = '';
    } else if (mode === 'stock_error') {
        const sampleName = displayedItems.value[0]?.species_name || 'Ikan Kakap Merah';
        stockErrorMessage.value = `Stok ${sampleName} tidak mencukupi untuk jumlah yang diminta. Silakan sesuaikan kembali jumlah pesanan Anda.`;
        paymentFailedMessage.value = '';
    } else if (mode === 'payment_failed') {
        stockErrorMessage.value = '';
        paymentFailedMessage.value =
            'Transaksi Gagal / Menunggu Pembayaran: Pembayaran dibatalkan atau melewati batas waktu. Alokasi stok produk telah dikembalikan, silakan coba bayar ulang.';
    }
};

// Format Angka & Rupiah
const formatRupiah = (value) => {
    return 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value || 0));
};

const formatKg = (value) => {
    return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(value || 0)) + ' Kg';
};

const itemCountLabel = computed(() => {
    const count = displayedItems.value.length;
    const words = { 1: 'Satu', 2: 'Dua', 3: 'Tiga', 4: 'Empat', 5: 'Lima' };
    const prefix = words[count] || String(count);
    return `${prefix} produk hasil tangkapan segar.`;
});

// Buka Snap Window (Live Snap JS bila tersedia, atau Built-in Midtrans Sandbox Modal)
const openSnapPaymentWindow = (snapToken, snapMode) => {
    currentSnapToken.value = snapToken;

    if (snapMode === 'midtrans_live' && typeof window !== 'undefined' && window.snap) {
        window.snap.pay(snapToken, {
            onSuccess: (result) => submitSnapCallback('settlement', result?.payment_type || 'midtrans'),
            onPending: (result) => submitSnapCallback('pending', result?.payment_type || 'midtrans'),
            onError: (result) => submitSnapCallback('failed', result?.payment_type || 'midtrans'),
            onClose: () => submitSnapCallback('cancel', 'midtrans'),
        });
        return;
    }

    isSnapModalOpen.value = true;
};

// AC #1, #2, #3: Submit Checkout / Lanjut ke Pembayaran
const handlePayNow = async () => {
    if (isProcessing.value) return;

    // Jika sedang pada pesanan yang gagal/menunggu pembayaran -> jalankan Retry Payment (AC #5)
    if (currentOrder.value && ['batal', 'menunggu_pembayaran'].includes(currentOrder.value.status)) {
        await handleRetryPayment();
        return;
    }

    if (previewState.value === 'stock_error') {
        return;
    }

    fieldErrors.value = {};
    stockErrorMessage.value = '';
    paymentFailedMessage.value = '';
    successBannerMessage.value = '';

    // Validasi ringan di sisi klien
    if (!form.value.recipient_name.trim()) {
        fieldErrors.value.recipient_name = 'Nama penerima wajib diisi.';
    }
    if (!form.value.phone.trim()) {
        fieldErrors.value.phone = 'Nomor telepon wajib diisi.';
    }
    if (!form.value.address.trim()) {
        fieldErrors.value.address = 'Alamat lengkap wajib diisi.';
    }
    if (Object.keys(fieldErrors.value).length > 0) {
        return;
    }

    isProcessing.value = true;
    try {
        const payload = {
            recipient_name: form.value.recipient_name,
            phone: form.value.phone,
            address: form.value.address,
            notes: form.value.notes,
            items: displayedItems.value.map((item) => ({
                product_id: item.product_id,
                quantity_kg: item.quantity_kg,
            })),
        };

        const { data } = await axios.post(route('customer.checkout.process'), payload);
        previewState.value = 'normal';
        currentOrder.value = data.order;
        openSnapPaymentWindow(data.snap_token, data.snap_mode);
    } catch (error) {
        const res = error.response;
        if (res?.status === 422) {
            if (res.data?.code === 'INSUFFICIENT_STOCK') {
                stockErrorMessage.value = res.data.message;
            } else if (res.data?.errors) {
                const mapped = {};
                Object.entries(res.data.errors).forEach(([k, v]) => {
                    mapped[k] = Array.isArray(v) ? v[0] : v;
                });
                fieldErrors.value = mapped;
            } else {
                stockErrorMessage.value = res.data?.message || 'Validasi gagal, periksa kembali pesanan Anda.';
            }
        } else {
            paymentFailedMessage.value =
                res?.data?.message || 'Terjadi gangguan jaringan saat menghubungi layanan pembayaran.';
        }
    } finally {
        isProcessing.value = false;
    }
};

// AC #4 & #5: Kirim hasil simulasi Snap Sandbox ke server
const submitSnapCallback = async (resultStatus, paymentType = null) => {
    if (!currentOrder.value || isSimulatingSnap.value) return;

    isSimulatingSnap.value = true;
    try {
        const chosenChannel = paymentType || selectedChannel.value;
        const { data } = await axios.post(
            route('customer.checkout.snap-result', currentOrder.value.order_id),
            {
                result_status: resultStatus,
                payment_type: chosenChannel,
            }
        );

        currentOrder.value = data.order;
        isSnapModalOpen.value = false;
        previewState.value = 'normal';

        if (data.order.status === 'lunas') {
            paymentFailedMessage.value = '';
            stockErrorMessage.value = '';
            successBannerMessage.value = data.message;
        } else if (data.order.status === 'batal') {
            successBannerMessage.value = '';
            paymentFailedMessage.value = data.message;
        } else {
            successBannerMessage.value = '';
            paymentFailedMessage.value =
                'Transaksi belum diselesaikan (Menunggu Pembayaran). Anda dapat melanjutkan pembayaran kapan saja.';
        }
    } catch (error) {
        paymentFailedMessage.value =
            error.response?.data?.message || 'Gagal memperbarui status pembayaran.';
    } finally {
        isSimulatingSnap.value = false;
    }
};

// AC #5: Tombol Coba Bayar Ulang
const handleRetryPayment = async () => {
    if (previewState.value === 'payment_failed' && !currentOrder.value) {
        previewState.value = 'normal';
        paymentFailedMessage.value = '';
        await handlePayNow();
        return;
    }

    if (!currentOrder.value || isProcessing.value) return;

    isProcessing.value = true;
    stockErrorMessage.value = '';
    paymentFailedMessage.value = '';

    try {
        const { data } = await axios.post(
            route('customer.checkout.retry', currentOrder.value.order_id)
        );
        previewState.value = 'normal';
        currentOrder.value = data.order;
        openSnapPaymentWindow(data.snap_token, data.snap_mode);
    } catch (error) {
        const res = error.response;
        if (res?.data?.code === 'INSUFFICIENT_STOCK') {
            stockErrorMessage.value = res.data.message;
        } else {
            paymentFailedMessage.value = res?.data?.message || 'Tidak dapat memulai ulang sesi pembayaran.';
        }
    } finally {
        isProcessing.value = false;
    }
};

const selectGroup = (group) => {
    selectedChannelGroup.value = group;
    selectedChannel.value = paymentChannels[group][0].id;
};
</script>

<template>
    <Head title="Checkout Pesanan - TangkapIN" />

    <CustomerLayout activeMenu="keranjang" :cartCount="displayedItems.length">
        <!-- ─── Breadcrumb (Beranda / Keranjang / Checkout sesuai Mockup) ──── -->
        <nav class="flex h-10 items-center gap-2 text-[11px]" aria-label="Breadcrumb">
            <Link :href="route('customer.checkout')" class="font-medium text-[#4A5F62] hover:text-[#14282B]">
                Beranda
            </Link>
            <span class="font-bold text-[#4A5F62]">/</span>
            <Link :href="route('customer.checkout')" class="font-medium text-[#4A5F62] hover:text-[#14282B]">
                Keranjang
            </Link>
            <span class="font-bold text-[#4A5F62]">/</span>
            <span class="font-bold text-[#14282B]">Checkout</span>
        </nav>

        <!-- ─── Judul Halaman Checkout ─────────────────────────────────────── -->
        <div class="pt-3">
            <h1 class="text-[28px] font-extrabold leading-[38px] tracking-[-0.4px] text-[#09090B]">
                Checkout
            </h1>
            <p class="mt-1 text-[12px] font-medium leading-4 text-[#4A5F62]">
                Lengkapi alamat dan selesaikan pembayaran pesanan hasil laut segar Anda.
            </p>
        </div>

        <!-- ─── Banner Sukses Pembayaran Lunas / Invoice (AC #4) ──────────── -->
        <div
            v-if="isOrderPaid"
            class="mt-5 flex flex-col gap-3 rounded-[18px] border border-[#94C5A1] bg-[#E4F5E9] p-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#D3F0DC] text-[#14532D]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-[14px] font-extrabold text-[#14532D]">
                        Pembayaran Berhasil Diverifikasi ({{ currentOrder?.payment_type }})
                    </h2>
                    <p class="mt-0.5 text-[12px] text-[#42664D]">
                        {{ successBannerMessage || `Invoice ${invoiceNumber} telah berstatus Lunas dan stok resmi dipotong untuk pengiriman Anda.` }}
                    </p>
                </div>
            </div>
            <span
                class="inline-flex h-8 shrink-0 items-center self-start rounded-full bg-[#14532D] px-3.5 text-[11px] font-extrabold text-white sm:self-center"
            >
                Status: Lunas
            </span>
        </div>

        <!-- ─── Alert Peringatan Stok Tidak Mencukupi (AC #2) ─────────────── -->
        <div
            v-if="isStockInsufficientActive"
            class="mt-5 flex items-start gap-3.5 rounded-[18px] border border-[#E6B86A] bg-[#FEF6E4] p-4 text-[#5A4300]"
            role="alert"
        >
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F6E6B8] text-[#5A4300]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                </svg>
            </div>
            <div class="flex-1">
                <h3 class="text-[13px] font-extrabold text-[#5A4300]">
                    Stok Produk Tidak Mencukupi
                </h3>
                <p class="mt-0.5 text-[12px] leading-relaxed text-[#6E5306]">
                    {{ stockErrorMessage }}
                </p>
            </div>
        </div>

        <!-- ─── Alert Transaksi Gagal / Batal + Aksi Bayar Ulang (AC #5) ──── -->
        <div
            v-if="isPaymentFailedActive"
            class="mt-5 flex flex-col gap-3 rounded-[18px] border border-[#E5AAA2] bg-[#FDECEC] p-4 sm:flex-row sm:items-center sm:justify-between"
            role="alert"
        >
            <div class="flex items-start gap-3.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F8D7D3] text-[#7A1F14]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <circle cx="12" cy="12" r="9" />
                        <line x1="15" y1="9" x2="9" y2="15" />
                        <line x1="9" y1="9" x2="15" y2="15" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-[13px] font-extrabold text-[#7A1F14]">
                        Transaksi Gagal / Menunggu Pembayaran
                    </h3>
                    <p class="mt-0.5 text-[12px] leading-relaxed text-[#7A1F14]/90">
                        {{ paymentFailedMessage || 'Pembayaran belum berhasil diselesaikan. Alokasi stok produk telah dikembalikan secara otomatis.' }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                :disabled="isProcessing"
                @click="handleRetryPayment"
                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full bg-[#C2410C] px-4 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-[#a63608] disabled:opacity-50"
            >
                <span>Coba Bayar Ulang</span>
            </button>
        </div>

        <!-- ─── Grid Utama 2 Kolom (Kiri: Form + Detail + Invoice, Kanan: Ringkasan Sticky) ─── -->
        <div class="mt-5 grid grid-cols-1 items-start gap-4 lg:grid-cols-[1fr_336px]">
            <!-- KOLOM KIRI -->
            <div class="space-y-4">
                <!-- 1. Kartu Alamat Pengiriman (Mockup AddressForm) -->
                <section
                    class="rounded-[19.2px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.04)]"
                >
                    <div>
                        <h2 class="text-[19px] font-extrabold leading-7 tracking-[-0.45px] text-[#09090B]">
                            Alamat Pengiriman
                        </h2>
                        <p class="mt-1 text-[12px] font-normal leading-4 text-[#4A5F62]">
                            Pastikan alamat lengkap agar pesanan tiba dengan tepat waktu dan tetap segar.
                        </p>
                    </div>

                    <div class="mt-5 space-y-4">
                        <!-- Baris 1: Nama Penerima & Nomor Telepon -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Nama Penerima -->
                            <div>
                                <label for="recipient_name" class="block text-[12px] font-semibold text-[#09090B]">
                                    Nama Penerima
                                </label>
                                <div
                                    class="mt-2 flex h-[46px] items-center gap-2.5 rounded-[12px] border bg-white px-3.5 transition focus-within:border-[#0F2F33]"
                                    :class="fieldErrors.recipient_name ? 'border-red-500' : 'border-[#E4E0D8]'"
                                >
                                    <svg
                                        class="h-[18px] w-[17px] shrink-0 text-[#4A5F62]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <circle cx="12" cy="8" r="4" />
                                        <path d="M4 20c1.8-3.6 5-5.5 8-5.5s6.2 1.9 8 5.5" />
                                    </svg>
                                    <input
                                        id="recipient_name"
                                        v-model="form.recipient_name"
                                        :disabled="isOrderPaid"
                                        type="text"
                                        placeholder="Masukkan nama penerima"
                                        class="w-full border-0 bg-transparent p-0 text-[12px] font-medium text-[#14282B] placeholder:text-[#14282B]/45 focus:outline-none focus:ring-0 disabled:opacity-60"
                                    />
                                </div>
                                <p v-if="fieldErrors.recipient_name" class="mt-1 text-[11px] font-semibold text-red-600">
                                    {{ fieldErrors.recipient_name }}
                                </p>
                            </div>

                            <!-- Nomor Telepon -->
                            <div>
                                <label for="phone" class="block text-[12px] font-semibold text-[#09090B]">
                                    Nomor Telepon
                                </label>
                                <div
                                    class="mt-2 flex h-[46px] items-center gap-2.5 rounded-[12px] border bg-white px-3.5 transition focus-within:border-[#0F2F33]"
                                    :class="fieldErrors.phone ? 'border-red-500' : 'border-[#E4E0D8]'"
                                >
                                    <svg
                                        class="h-[18px] w-[17px] shrink-0 text-[#4A5F62]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92Z" />
                                    </svg>
                                    <input
                                        id="phone"
                                        v-model="form.phone"
                                        :disabled="isOrderPaid"
                                        type="tel"
                                        placeholder="0812 3456 7890"
                                        class="w-full border-0 bg-transparent p-0 text-[12px] font-medium text-[#14282B] placeholder:text-[#14282B]/45 focus:outline-none focus:ring-0 disabled:opacity-60"
                                    />
                                </div>
                                <p v-if="fieldErrors.phone" class="mt-1 text-[11px] font-semibold text-red-600">
                                    {{ fieldErrors.phone }}
                                </p>
                            </div>
                        </div>

                        <!-- Baris 2: Alamat Lengkap -->
                        <div>
                            <label for="address" class="block text-[12px] font-semibold text-[#09090B]">
                                Alamat Lengkap
                            </label>
                            <div
                                class="mt-2 flex min-h-[78px] items-start gap-2.5 rounded-[12px] border bg-white px-3.5 py-3 transition focus-within:border-[#0F2F33]"
                                :class="fieldErrors.address ? 'border-red-500' : 'border-[#E4E0D8]'"
                            >
                                <svg
                                    class="mt-0.5 h-[18px] w-[18px] shrink-0 text-[#4A5F62]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                <textarea
                                    id="address"
                                    v-model="form.address"
                                    :disabled="isOrderPaid"
                                    rows="2"
                                    placeholder="Masukkan nama jalan, nomor rumah, kelurahan, kecamatan, dan kota"
                                    class="w-full resize-none border-0 bg-transparent p-0 text-[12px] font-medium leading-[19px] text-[#14282B] placeholder:text-[#14282B]/45 focus:outline-none focus:ring-0 disabled:opacity-60"
                                ></textarea>
                            </div>
                            <p v-if="fieldErrors.address" class="mt-1 text-[11px] font-semibold text-red-600">
                                {{ fieldErrors.address }}
                            </p>
                        </div>

                        <!-- Baris 3: Catatan (opsional) -->
                        <div>
                            <label for="notes" class="block text-[12px] font-semibold text-[#09090B]">
                                Catatan (opsional)
                            </label>
                            <div
                                class="mt-2 flex min-h-[78px] items-start gap-2.5 rounded-[12px] border border-[#E4E0D8] bg-white px-3.5 py-3 transition focus-within:border-[#0F2F33]"
                            >
                                <svg
                                    class="mt-0.5 h-[18px] w-[18px] shrink-0 text-[#4A5F62]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                    <polyline points="14 2 14 8 20 8" />
                                    <line x1="8" y1="13" x2="16" y2="13" />
                                    <line x1="8" y1="17" x2="13" y2="17" />
                                </svg>
                                <textarea
                                    id="notes"
                                    v-model="form.notes"
                                    :disabled="isOrderPaid"
                                    rows="2"
                                    placeholder="Contoh: Titip di pos satpam jika tidak ada orang."
                                    class="w-full resize-none border-0 bg-transparent p-0 text-[12px] font-medium leading-[19px] text-[#14282B] placeholder:text-[#14282B]/50 focus:outline-none focus:ring-0 disabled:opacity-60"
                                ></textarea>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 2. Kartu Detail Belanja (Mockup Section Detail Belanja) -->
                <section
                    class="overflow-hidden rounded-[19.2px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.04)]"
                >
                    <div class="p-6">
                        <h2 class="text-[19px] font-extrabold leading-7 tracking-[-0.45px] text-[#09090B]">
                            Detail Belanja
                        </h2>
                        <p class="mt-1 text-[12px] font-normal leading-4 text-[#4A5F62]">
                            {{ itemCountLabel }}
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[576px] border-collapse text-left">
                            <thead>
                                <tr class="h-[44px] bg-[#F3F2EE]">
                                    <th class="px-[18px] text-[10px] font-bold tracking-[0.42px] text-[#4A5F62] uppercase">
                                        Produk
                                    </th>
                                    <th class="px-[18px] text-[10px] font-bold tracking-[0.42px] text-[#4A5F62] uppercase">
                                        Jumlah
                                    </th>
                                    <th class="px-[18px] text-[10px] font-bold tracking-[0.42px] text-[#4A5F62] uppercase">
                                        Harga/Kg
                                    </th>
                                    <th class="px-[18px] text-[10px] font-bold tracking-[0.42px] text-[#4A5F62] uppercase">
                                        Subtotal
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in displayedItems"
                                    :key="item.product_id"
                                    class="h-[66px] border-t border-[#E4E0D8]"
                                >
                                    <td class="px-[18px] py-3">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="flex h-[36px] w-[36px] shrink-0 items-center justify-center rounded-[12px] bg-[#E4EDED] text-[10px] font-extrabold text-[#0F2F33]"
                                            >
                                                {{ item.initials }}
                                            </div>
                                            <div>
                                                <p class="text-[12px] font-bold leading-[18px] text-[#14282B]">
                                                    {{ item.species_name }}
                                                </p>
                                                <p
                                                    v-if="previewState === 'stock_error'"
                                                    class="text-[10px] font-semibold text-[#C2410C]"
                                                >
                                                    Stok berubah — periksa ketersediaan
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-[18px] py-3 text-[12px] font-medium text-[#4A5F62]">
                                        {{ formatKg(item.quantity_kg) }}
                                    </td>
                                    <td class="px-[18px] py-3 text-[12px] font-medium text-[#4A5F62]">
                                        {{ formatRupiah(item.price_per_kg) }}
                                    </td>
                                    <td class="px-[18px] py-3 text-[12px] font-bold text-[#14282B]">
                                        {{ formatRupiah(item.subtotal) }}
                                    </td>
                                </tr>
                                <tr v-if="displayedItems.length === 0">
                                    <td colspan="4" class="px-[18px] py-8 text-center text-[12px] text-[#4A5F62]">
                                        Belum ada produk di keranjang belanja Anda.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- 3. Kartu Invoice Ringkas (Mockup Section Invoice Ringkas) -->
                <section
                    class="rounded-[19.2px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.04)]"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[19px] font-extrabold leading-7 tracking-[-0.45px] text-[#09090B]">
                                Invoice Ringkas
                            </h2>
                            <p class="mt-1 text-[12px] font-normal leading-4 text-[#4A5F62]">
                                Informasi transaksi Anda.
                            </p>
                        </div>

                        <span
                            class="inline-flex h-[31px] items-center rounded-full px-3 text-[10px] font-extrabold tracking-[0.12px]"
                            :class="[invoiceBadge.bg, invoiceBadge.text]"
                        >
                            {{ invoiceBadge.label }}
                        </span>
                    </div>

                    <div
                        class="mt-5 grid grid-cols-1 gap-4 rounded-[16px] bg-[#F6F4F0] p-4 sm:grid-cols-3"
                    >
                        <div>
                            <span class="block text-[10px] font-bold tracking-[0.37px] text-[#4A5F62] uppercase">
                                Nomor Invoice
                            </span>
                            <span class="mt-1 block text-[12px] font-bold text-[#09090B]">
                                {{ invoiceNumber }}
                            </span>
                        </div>

                        <div>
                            <span class="block text-[10px] font-bold tracking-[0.37px] text-[#4A5F62] uppercase">
                                Tanggal
                            </span>
                            <span class="mt-1 block text-[12px] font-bold text-[#09090B]">
                                {{ invoiceDate }}
                            </span>
                        </div>

                        <div class="sm:text-right">
                            <span class="block text-[10px] font-bold tracking-[0.37px] text-[#4A5F62] uppercase">
                                Total Tagihan
                            </span>
                            <span class="mt-0.5 block text-[14px] font-extrabold tracking-[-0.15px] text-[#C2410C]">
                                {{ formatRupiah(grandTotal) }}
                            </span>
                        </div>
                    </div>
                </section>
            </div>

            <!-- KOLOM KANAN (Sticky Sidebar Ringkasan Pesanan) -->
            <aside
                class="rounded-[19.2px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.04)] lg:sticky lg:top-[96px]"
            >
                <div class="border-b border-[#E4E0D8] pb-4">
                    <h2 class="text-[19px] font-extrabold leading-7 tracking-[-0.45px] text-[#09090B]">
                        Ringkasan Pesanan
                    </h2>
                </div>

                <!-- Rincian Biaya & Berat -->
                <div class="space-y-3 border-b border-[#E4E0D8] py-5 text-[12px]">
                    <div class="flex items-center justify-between">
                        <span class="text-[#4A5F62]">Subtotal produk</span>
                        <span class="font-bold text-[#14282B]">{{ formatRupiah(subtotalProduk) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#4A5F62]">Biaya pengiriman</span>
                        <span class="font-bold text-[#14282B]">{{ formatRupiah(shippingFee) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#4A5F62]">Total berat</span>
                        <span class="font-bold text-[#14282B]">{{ formatKg(totalWeightKg) }}</span>
                    </div>
                </div>

                <!-- Total Akhir -->
                <div class="flex items-end justify-between py-5">
                    <span class="text-[14px] font-semibold text-[#09090B]">Total</span>
                    <span class="text-[20px] font-extrabold leading-7 tracking-[-0.45px] text-[#C2410C]">
                        {{ formatRupiah(grandTotal) }}
                    </span>
                </div>

                <!-- Tombol Utama Pembayaran / Bayar Ulang / Lunas -->
                <button
                    v-if="!isOrderPaid"
                    type="button"
                    :disabled="isProcessing || displayedItems.length === 0 || previewState === 'stock_error'"
                    @click="handlePayNow"
                    class="flex h-[52px] w-full items-center justify-center gap-2 rounded-full bg-[#C2410C] px-5 text-[12px] font-extrabold text-white shadow-[0px_8px_18px_rgba(194,65,12,0.16)] transition hover:bg-[#a63608] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span v-if="isProcessing">Memproses Pesanan...</span>
                    <span v-else-if="isPaymentFailedActive || currentOrder?.status === 'menunggu_pembayaran'">
                        {{ currentOrder?.status === 'batal' || previewState === 'payment_failed' ? 'Coba Bayar Ulang' : 'Lanjut ke Pembayaran' }}
                    </span>
                    <span v-else>Bayar Sekarang</span>

                    <svg
                        v-if="!isProcessing"
                        class="h-4 w-4 text-white"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <polyline points="9 18 15 12 9 6" />
                    </svg>
                </button>

                <div
                    v-else
                    class="flex h-[52px] w-full items-center justify-center gap-2 rounded-full bg-[#14532D] px-5 text-[12px] font-extrabold text-white"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                    <span>Pembayaran Selesai</span>
                </div>

                <!-- Keterangan Keamanan Midtrans -->
                <div class="flex items-center justify-center gap-1.5 pt-3 text-[10px] text-[#4A5F62]">
                    <svg
                        class="h-3.5 w-3.5 shrink-0 text-[#4A5F62]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                    </svg>
                    <span>Pembayaran aman melalui Midtrans</span>
                </div>

                <!-- Pratinjau State (Sesuai Mockup Figma) -->
                <div class="mt-5 border-t border-dashed border-[#E4E0D8] pt-4">
                    <span class="block text-[10px] font-bold tracking-[0.37px] text-[#4A5F62] uppercase">
                        Pratinjau state
                    </span>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            @click="setPreviewMode('normal')"
                            class="h-[30px] rounded-full border px-2.5 text-[10px] font-semibold transition"
                            :class="
                                previewState === 'normal'
                                    ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                    : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:border-[#0F2F33]'
                            "
                        >
                            Normal
                        </button>
                        <button
                            type="button"
                            @click="setPreviewMode('stock_error')"
                            class="h-[30px] rounded-full border px-2.5 text-[10px] font-semibold transition"
                            :class="
                                previewState === 'stock_error'
                                    ? 'border-[#5A4300] bg-[#F6E6B8] text-[#5A4300]'
                                    : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:border-[#5A4300]'
                            "
                        >
                            Stok tidak cukup
                        </button>
                        <button
                            type="button"
                            @click="setPreviewMode('payment_failed')"
                            class="h-[30px] rounded-full border px-2.5 text-[10px] font-semibold transition"
                            :class="
                                previewState === 'payment_failed'
                                    ? 'border-[#7A1F14] bg-[#F8D7D3] text-[#7A1F14]'
                                    : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:border-[#7A1F14]'
                            "
                        >
                            Pembayaran gagal
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        <!-- ─── POP-UP SNAP WINDOW MIDTRANS SANDBOX (AC #3, #4, #5) ──────────── -->
        <div
            v-if="isSnapModalOpen && currentOrder"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4 backdrop-blur-xs"
        >
            <div
                class="w-full max-w-[440px] overflow-hidden rounded-[22px] border border-[#E4E0D8] bg-white shadow-2xl"
                role="dialog"
                aria-modal="true"
                aria-label="Midtrans Sandbox Snap Window"
            >
                <!-- Header Snap Midtrans Sandbox -->
                <div class="bg-[#0F2F33] px-6 py-4 text-white">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-[#F58A5C] px-2 py-0.5 text-[9px] font-extrabold tracking-wider text-[#0F2F33] uppercase">
                                SANDBOX
                            </span>
                            <span class="text-[13px] font-extrabold tracking-tight">
                                Midtrans Snap Payment
                            </span>
                        </div>
                        <button
                            type="button"
                            :disabled="isSimulatingSnap"
                            @click="submitSnapCallback('pending')"
                            class="rounded-lg p-1 text-[#C8D6D6] transition hover:bg-white/10 hover:text-white"
                            aria-label="Tutup jendela pembayaran"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="mt-3 flex items-end justify-between border-t border-white/15 pt-3">
                        <div>
                            <p class="text-[10px] text-[#86A4A6] uppercase">Total Pembayaran</p>
                            <p class="text-[20px] font-extrabold text-white">
                                {{ formatRupiah(currentOrder.total_amount) }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] text-[#86A4A6]">Order ID</p>
                            <p class="text-[11px] font-bold text-[#F58A5C]">{{ invoiceNumber }}</p>
                        </div>
                    </div>
                </div>

                <!-- Pilihan Kategori Metode Pembayaran Digital (VA, E-Wallet, QRIS) -->
                <div class="p-5">
                    <p class="text-[11px] font-extrabold tracking-wide text-[#4A5F62] uppercase">
                        Pilih Metode Pembayaran Digital
                    </p>

                    <div class="mt-2.5 grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            @click="selectGroup('va')"
                            class="rounded-xl border py-2 text-[11px] font-extrabold transition"
                            :class="
                                selectedChannelGroup === 'va'
                                    ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                    : 'border-[#E4E0D8] bg-[#FBFAF8] text-[#4A5F62]'
                            "
                        >
                            Virtual Account
                        </button>
                        <button
                            type="button"
                            @click="selectGroup('ewallet')"
                            class="rounded-xl border py-2 text-[11px] font-extrabold transition"
                            :class="
                                selectedChannelGroup === 'ewallet'
                                    ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                    : 'border-[#E4E0D8] bg-[#FBFAF8] text-[#4A5F62]'
                            "
                        >
                            E-Wallet
                        </button>
                        <button
                            type="button"
                            @click="selectGroup('qris')"
                            class="rounded-xl border py-2 text-[11px] font-extrabold transition"
                            :class="
                                selectedChannelGroup === 'qris'
                                    ? 'border-[#0F2F33] bg-[#0F2F33] text-white'
                                    : 'border-[#E4E0D8] bg-[#FBFAF8] text-[#4A5F62]'
                            "
                        >
                            QRIS
                        </button>
                    </div>

                    <!-- Daftar Channel -->
                    <div class="mt-3 space-y-2">
                        <label
                            v-for="ch in paymentChannels[selectedChannelGroup]"
                            :key="ch.id"
                            class="flex cursor-pointer items-center justify-between rounded-xl border p-3 transition"
                            :class="
                                selectedChannel === ch.id
                                    ? 'border-[#C2410C] bg-[#FAE6DD]/35'
                                    : 'border-[#E4E0D8] bg-white hover:bg-[#FBFAF8]'
                            "
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-8 w-10 items-center justify-center rounded-lg bg-[#E4EDED] text-[10px] font-extrabold text-[#0F2F33]"
                                >
                                    {{ ch.badge }}
                                </span>
                                <div>
                                    <p class="text-[12px] font-bold text-[#14282B]">{{ ch.name }}</p>
                                    <p class="font-mono text-[10px] text-[#4A5F62]">{{ ch.code }}</p>
                                </div>
                            </div>
                            <input
                                type="radio"
                                name="snap_channel"
                                :value="ch.id"
                                v-model="selectedChannel"
                                class="text-[#C2410C] focus:ring-[#C2410C]"
                            />
                        </label>
                    </div>

                    <!-- Simulasi QR Box jika memilih QRIS -->
                    <div
                        v-if="selectedChannelGroup === 'qris'"
                        class="mt-3 flex flex-col items-center rounded-xl border border-dashed border-[#E4E0D8] bg-[#FBFAF8] p-3 text-center"
                    >
                        <div class="grid h-24 w-24 grid-cols-4 gap-1 rounded-lg border border-[#0F2F33]/20 bg-white p-2">
                            <div class="rounded-xs bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]/20"></div>
                            <div class="bg-[#0F2F33]"></div>
                            <div class="rounded-xs bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]/20"></div>
                            <div class="bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]/20"></div>
                            <div class="bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]/20"></div>
                            <div class="bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]/20"></div>
                            <div class="rounded-xs bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]"></div>
                            <div class="bg-[#0F2F33]/20"></div>
                            <div class="rounded-xs bg-[#0F2F33]"></div>
                        </div>
                        <span class="mt-1.5 text-[10px] font-semibold text-[#4A5F62]">
                            QRIS Simulasi Midtrans Sandbox
                        </span>
                    </div>

                    <!-- Tombol Aksi Simulasi Sandbox (AC #4 & AC #5) -->
                    <div class="mt-5 space-y-2">
                        <button
                            type="button"
                            :disabled="isSimulatingSnap"
                            @click="submitSnapCallback('settlement')"
                            class="flex h-[46px] w-full items-center justify-center rounded-full bg-[#C2410C] px-4 text-[12px] font-extrabold text-white shadow-sm transition hover:bg-[#a63608] disabled:opacity-50"
                        >
                            {{ isSimulatingSnap ? 'Memverifikasi...' : 'Selesaikan Pembayaran (Simulasi Sukses)' }}
                        </button>

                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                :disabled="isSimulatingSnap"
                                @click="submitSnapCallback('expire')"
                                class="h-[38px] rounded-full border border-[#E5AAA2] bg-[#FDECEC] px-3 text-[10px] font-extrabold text-[#7A1F14] transition hover:bg-[#F8D7D3] disabled:opacity-50"
                            >
                                Simulasikan Gagal / Batal
                            </button>
                            <button
                                type="button"
                                :disabled="isSimulatingSnap"
                                @click="submitSnapCallback('pending')"
                                class="h-[38px] rounded-full border border-[#E4E0D8] bg-white px-3 text-[10px] font-extrabold text-[#4A5F62] transition hover:bg-gray-50 disabled:opacity-50"
                            >
                                Bayar Nanti (Pending)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </CustomerLayout>
</template>
