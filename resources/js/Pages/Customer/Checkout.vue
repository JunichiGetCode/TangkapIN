<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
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
            shipping_rate_per_kg: 5000,
            shipping_fee: 0,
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
            simulator_url: 'https://simulator.sandbox.midtrans.com',
        }),
    },
});

// Form Alamat Pengiriman (AC #1)
const form = ref({
    recipient_name: props.customerDefaults.recipient_name || '',
    phone: props.customerDefaults.phone || '0812 3456 7890',
    address:
        props.customerDefaults.address ||
        'Jl. Pelabuhan Baru No. 18, Kel. Tanjung Mas, Semarang Utara',
    notes: props.customerDefaults.notes || '',
});

const fieldErrors = ref({});
const isProcessing = ref(false);
const isSyncingStatus = ref(false);
const isCancellingOrder = ref(false);
const isSnapPopupActive = ref(false);
const copiedCode = ref(false);

// State pesanan aktif & token Midtrans Snap resmi
const currentOrder = ref(props.activeOrder ? { ...props.activeOrder } : null);
const currentSnapToken = ref(props.activeOrder?.snap_token || '');
const currentSnapRedirectUrl = ref(props.activeOrder?.snap_redirect_url || '');

// State Pratinjau & Error/Notifikasi Dinamis (Normal | Stok Tidak Cukup | Pembayaran Gagal | Lunas)
const previewState = ref('normal'); // 'normal' | 'stock_error' | 'payment_failed'
const stockErrorMessage = ref('');
const paymentFailedMessage = ref('');
const successBannerMessage = ref('');
const pendingInfoMessage = ref('');

let pollTimer = null;
let snapScriptPromise = null;

// Pastikan script resmi Midtrans Snap JS termuat di browser dengan Client Key dari .env
const ensureSnapScriptLoaded = () => {
    if (typeof window === 'undefined') {
        return Promise.resolve(false);
    }

    if (window.snap && typeof window.snap.pay === 'function') {
        return Promise.resolve(true);
    }

    if (!props.midtrans?.client_key) {
        return Promise.resolve(false);
    }

    if (snapScriptPromise) {
        return snapScriptPromise;
    }

    snapScriptPromise = new Promise((resolve) => {
        const existing = document.getElementById('midtrans-snap-script');
        if (existing) {
            existing.addEventListener('load', () => resolve(Boolean(window.snap)));
            existing.addEventListener('error', () => resolve(false));
            setTimeout(() => resolve(Boolean(window.snap)), 2500);
            return;
        }

        const script = document.createElement('script');
        script.id = 'midtrans-snap-script';
        script.src = props.midtrans.snap_js_url || 'https://app.sandbox.midtrans.com/snap/snap.js';
        script.setAttribute('data-client-key', props.midtrans.client_key);
        script.async = true;
        script.onload = () => resolve(Boolean(window.snap));
        script.onerror = () => {
            snapScriptPromise = null;
            resolve(false);
        };
        document.head.appendChild(script);
    });

    return snapScriptPromise;
};

// Polling otomatis setiap 4 detik saat menunggu pembayaran di Midtrans Simulator
const stopStatusPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const startStatusPolling = () => {
    stopStatusPolling();
    if (!currentOrder.value || currentOrder.value.status !== 'menunggu_pembayaran') {
        return;
    }

    pollTimer = setInterval(async () => {
        if (
            document.visibilityState !== 'visible' ||
            isSnapPopupActive.value ||
            isSyncingStatus.value ||
            isProcessing.value ||
            !currentOrder.value ||
            currentOrder.value.status !== 'menunggu_pembayaran'
        ) {
            return;
        }

        await syncMidtransStatus('auto_poll', true);
    }, 4000);
};

watch(
    () => currentOrder.value?.status,
    (newStatus) => {
        if (newStatus === 'menunggu_pembayaran') {
            startStatusPolling();
        } else {
            stopStatusPolling();
        }
    }
);

onMounted(() => {
    if (props.midtrans?.has_live_keys && props.midtrans?.client_key) {
        ensureSnapScriptLoaded();
    }

    if (currentOrder.value?.status === 'menunggu_pembayaran') {
        startStatusPolling();
    }
});

onUnmounted(() => {
    stopStatusPolling();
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

const shippingRatePerKg = computed(() => Number(props.summary.shipping_rate_per_kg || 5000));

const totalWeightKg = computed(() => {
    if (currentOrder.value) return Number(currentOrder.value.total_weight_kg || 0);
    return Number(props.summary.total_weight_kg || 0);
});

const shippingFee = computed(() => {
    if (currentOrder.value) return Number(currentOrder.value.shipping_fee || 0);
    if (displayedItems.value.length === 0) return 0;
    if (props.summary.shipping_fee !== undefined && props.summary.shipping_fee !== null) {
        return Number(props.summary.shipping_fee);
    }
    return Math.round(totalWeightKg.value * shippingRatePerKg.value);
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
    return (
        previewState.value === 'normal' &&
        ['lunas', 'dikirim'].includes(currentOrder.value?.status || '')
    );
});

const isOrderPendingPayment = computed(() => {
    return (
        previewState.value === 'normal' &&
        !isPaymentFailedActive.value &&
        currentOrder.value?.status === 'menunggu_pembayaran'
    );
});

const paymentInstruction = computed(() => {
    return currentOrder.value?.payment_instruction || null;
});

// Tombol Pratinjau State sesuai Mockup Figma
const setPreviewMode = (mode) => {
    previewState.value = mode;
    fieldErrors.value = {};
    successBannerMessage.value = '';
    pendingInfoMessage.value = '';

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
    return (
        'Rp' +
        new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value || 0))
    );
};

const formatKg = (value) => {
    return (
        new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        }).format(Number(value || 0)) + ' Kg'
    );
};

const itemCountLabel = computed(() => {
    const count = displayedItems.value.length;
    const words = { 1: 'Satu', 2: 'Dua', 3: 'Tiga', 4: 'Empat', 5: 'Lima' };
    const prefix = words[count] || String(count);
    return `${prefix} produk hasil tangkapan segar.`;
});

const copyPaymentCode = async (code) => {
    if (!code || typeof navigator === 'undefined' || !navigator.clipboard) return;
    try {
        await navigator.clipboard.writeText(code);
        copiedCode.value = true;
        setTimeout(() => {
            copiedCode.value = false;
        }, 2000);
    } catch {
        // abaikan
    }
};

// Buka Jendela Resmi Midtrans Snap (snap.js Popup atau Redirect Halaman Resmi Midtrans)
const openOfficialMidtransSnap = async (snapToken, redirectUrl = '') => {
    currentSnapToken.value = snapToken || currentSnapToken.value;
    currentSnapRedirectUrl.value = redirectUrl || currentSnapRedirectUrl.value;

    if (!currentSnapToken.value) {
        paymentFailedMessage.value = 'Token pembayaran Midtrans tidak ditemukan.';
        return;
    }

    const snapReady = await ensureSnapScriptLoaded();

    if (snapReady && window.snap && typeof window.snap.pay === 'function') {
        isSnapPopupActive.value = true;
        window.snap.pay(currentSnapToken.value, {
            onSuccess: async () => {
                isSnapPopupActive.value = false;
                await syncMidtransStatus('on_success', false);
            },
            onPending: async () => {
                isSnapPopupActive.value = false;
                await syncMidtransStatus('on_pending', false);
            },
            onError: async () => {
                isSnapPopupActive.value = false;
                await syncMidtransStatus('on_error', false);
            },
            onClose: async () => {
                isSnapPopupActive.value = false;
                await syncMidtransStatus('on_close', false);
            },
        });
        return;
    }

    // Jika snap.js terblokir browser/adblock namun redirect_url resmi Midtrans tersedia, arahkan ke web Midtrans
    if (currentSnapRedirectUrl.value) {
        window.location.href = currentSnapRedirectUrl.value;
        return;
    }

    paymentFailedMessage.value =
        'Gagal memuat modul Midtrans Snap JS. Pastikan koneksi internet aktif dan MIDTRANS_CLIENT_KEY di .env sudah benar.';
};

// Sinkronisasi status transaksi langsung ke Midtrans Core API v2
const syncMidtransStatus = async (clientContext = 'manual_check', silent = false) => {
    if (!currentOrder.value?.order_id || isSyncingStatus.value) return;

    isSyncingStatus.value = true;
    try {
        const { data } = await axios.post(
            route('customer.checkout.sync-status', currentOrder.value.order_id),
            { client_context: clientContext }
        );

        currentOrder.value = data.order;
        if (data.order?.snap_token) {
            currentSnapToken.value = data.order.snap_token;
        }
        if (data.order?.snap_redirect_url) {
            currentSnapRedirectUrl.value = data.order.snap_redirect_url;
        }
        previewState.value = 'normal';

        if (['lunas', 'dikirim'].includes(data.order.status)) {
            stopStatusPolling();
            paymentFailedMessage.value = '';
            stockErrorMessage.value = '';
            pendingInfoMessage.value = '';
            successBannerMessage.value = data.message;
        } else if (data.order.status === 'batal') {
            stopStatusPolling();
            successBannerMessage.value = '';
            pendingInfoMessage.value = '';
            paymentFailedMessage.value = data.message;
        } else {
            paymentFailedMessage.value = '';
            if (!silent) {
                pendingInfoMessage.value =
                    'Selesaikan pembayaran melalui Web / Simulator Midtrans Sandbox. Halaman ini otomatis berubah menjadi Lunas segera setelah pembayaran Anda berhasil.';
            }
            startStatusPolling();
        }
    } catch (error) {
        if (!silent) {
            paymentFailedMessage.value =
                error.response?.data?.message ||
                'Gagal memeriksa status pembayaran ke Midtrans Sandbox.';
        }
    } finally {
        isSyncingStatus.value = false;
    }
};

// Batalkan transaksi pending secara eksplisit (AC #5)
const handleCancelPendingOrder = async () => {
    if (!currentOrder.value?.order_id || isCancellingOrder.value) return;

    isCancellingOrder.value = true;
    try {
        const { data } = await axios.post(
            route('customer.checkout.cancel', currentOrder.value.order_id)
        );
        stopStatusPolling();
        currentOrder.value = data.order;
        pendingInfoMessage.value = '';
        paymentFailedMessage.value = data.message;
    } catch (error) {
        paymentFailedMessage.value =
            error.response?.data?.message || 'Gagal membatalkan transaksi.';
    } finally {
        isCancellingOrder.value = false;
    }
};

// AC #1, #2, #3: Submit Checkout / Lanjut ke Pembayaran
const handlePayNow = async () => {
    if (isProcessing.value) return;

    // Jika pesanan sudah terbentuk dan masih menunggu pembayaran, buka kembali Snap Midtrans aktif
    if (currentOrder.value?.status === 'menunggu_pembayaran' && currentSnapToken.value) {
        await openOfficialMidtransSnap(currentSnapToken.value, currentSnapRedirectUrl.value);
        return;
    }

    // Jika pesanan berstatus batal -> jalankan Retry Payment (AC #5)
    if (currentOrder.value?.status === 'batal') {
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
    pendingInfoMessage.value = '';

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
        currentSnapToken.value = data.snap_token;
        currentSnapRedirectUrl.value = data.snap_redirect_url || '';

        await openOfficialMidtransSnap(data.snap_token, data.snap_redirect_url);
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
                paymentFailedMessage.value =
                    res.data?.message || 'Validasi gagal, periksa kembali konfigurasi pembayaran.';
            }
        } else {
            paymentFailedMessage.value =
                res?.data?.message ||
                'Terjadi gangguan jaringan saat menghubungi server Midtrans Sandbox.';
        }
    } finally {
        isProcessing.value = false;
    }
};

// AC #5: Tombol Coba Bayar Ulang (menerbitkan sesi Snap Token baru di Midtrans Sandbox)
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
    pendingInfoMessage.value = '';

    try {
        const { data } = await axios.post(
            route('customer.checkout.retry', currentOrder.value.order_id)
        );
        previewState.value = 'normal';
        currentOrder.value = data.order;
        currentSnapToken.value = data.snap_token;
        currentSnapRedirectUrl.value = data.snap_redirect_url || '';

        await openOfficialMidtransSnap(data.snap_token, data.snap_redirect_url);
    } catch (error) {
        const res = error.response;
        if (res?.data?.code === 'INSUFFICIENT_STOCK') {
            stockErrorMessage.value = res.data.message;
        } else {
            paymentFailedMessage.value =
                res?.data?.message || 'Tidak dapat memulai ulang sesi pembayaran Midtrans.';
        }
    } finally {
        isProcessing.value = false;
    }
};
</script>

<template>
    <Head title="Checkout Pesanan - TangkapIN" />

    <CustomerLayout activeMenu="keranjang" :cartCount="isOrderPaid ? 0 : null">
        <!-- ─── Breadcrumb (Beranda / Keranjang / Checkout sesuai Mockup) ──── -->
        <nav class="flex h-10 items-center gap-2 text-[11px]" aria-label="Breadcrumb">
            <Link :href="route('customer.katalog')" class="font-medium text-[#4A5F62] hover:text-[#14282B]">
                Beranda
            </Link>
            <span class="font-bold text-[#4A5F62]">/</span>
            <Link :href="route('cart.index')" class="font-medium text-[#4A5F62] hover:text-[#14282B]">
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
                Lengkapi alamat dan selesaikan pembayaran pesanan hasil laut segar Anda melalui Midtrans Sandbox.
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
                        Pembayaran Berhasil Diverifikasi ({{ currentOrder?.payment_type || 'Midtrans' }})
                    </h2>
                    <p class="mt-0.5 text-[12px] text-[#42664D]">
                        {{
                            successBannerMessage ||
                            `Invoice ${invoiceNumber} telah berstatus Lunas di Midtrans Sandbox dan stok resmi dipotong untuk pengiriman Anda.`
                        }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                <Link
                    v-if="currentOrder?.order_id"
                    :href="route('customer.pesanan.show', currentOrder.order_id)"
                    class="inline-flex h-9 shrink-0 items-center rounded-full bg-[#14532D] px-4 text-[11px] font-extrabold text-white transition hover:bg-[#0f3f22]"
                >
                    Lacak Status Pesanan
                </Link>
                <Link
                    :href="route('customer.katalog')"
                    class="inline-flex h-9 shrink-0 items-center rounded-full border border-[#94C5A1] bg-white px-4 text-[11px] font-extrabold text-[#14532D] transition hover:bg-[#D3F0DC]"
                >
                    Belanja Lagi
                </Link>
            </div>
        </div>

        <!-- ─── Banner Menunggu Pembayaran Resmi Midtrans Sandbox + Link Simulator ─── -->
        <div
            v-if="isOrderPendingPayment"
            class="mt-5 rounded-[18px] border border-[#E6B86A] bg-[#FEF6E4] p-5 text-[#5A4300]"
        >
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-3.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F6E6B8] text-[#5A4300]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <polyline points="12 7 12 12 15 14" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-[13px] font-extrabold text-[#5A4300]">
                                Menunggu Penyelesaian Pembayaran di Midtrans Sandbox
                            </h3>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F6E6B8] px-2.5 py-0.5 text-[10px] font-bold text-[#5A4300]">
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[#C2410C]"></span>
                                Pantau Otomatis Aktif
                            </span>
                        </div>
                        <p class="mt-1 text-[12px] leading-relaxed text-[#6E5306]">
                            {{
                                pendingInfoMessage ||
                                'Pilih metode pembayaran pada jendela Midtrans Snap, lalu selesaikan simulasi bayar (VA / QRIS / E-Wallet / Kartu / Retail) di Web Simulator Midtrans Sandbox.'
                            }}
                        </p>

                        <!-- Tampilkan Nomor VA / Kode Bayar dari Midtrans apabila sudah dipilih -->
                        <div
                            v-if="paymentInstruction"
                            class="mt-3 inline-flex flex-wrap items-center gap-3 rounded-xl border border-[#E6B86A] bg-white px-3.5 py-2 text-[11px]"
                        >
                            <span class="font-extrabold text-[#0F2F33]">{{ paymentInstruction.channel }}</span>
                            <template v-if="paymentInstruction.code">
                                <span class="text-[#4A5F62]">{{ paymentInstruction.label }}:</span>
                                <code class="rounded bg-[#F6F4F0] px-2 py-0.5 font-mono text-[12px] font-extrabold text-[#C2410C]">
                                    {{ paymentInstruction.code }}
                                </code>
                                <button
                                    type="button"
                                    @click="copyPaymentCode(paymentInstruction.code)"
                                    class="font-extrabold text-[#0F2F33] underline hover:text-[#C2410C]"
                                >
                                    {{ copiedCode ? 'Tersalin!' : 'Salin Kode' }}
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="openOfficialMidtransSnap(currentSnapToken, currentSnapRedirectUrl)"
                        class="inline-flex h-9 items-center justify-center rounded-full bg-[#0F2F33] px-4 text-[11px] font-extrabold text-white transition hover:bg-[#194247]"
                    >
                        Buka Jendela Midtrans
                    </button>

                    <a
                        :href="midtrans.simulator_url || 'https://simulator.sandbox.midtrans.com'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-9 items-center justify-center gap-1 rounded-full bg-[#C2410C] px-4 text-[11px] font-extrabold text-white transition hover:bg-[#a63608]"
                    >
                        <span>Simulator Midtrans</span>
                        <span>↗</span>
                    </a>

                    <button
                        type="button"
                        :disabled="isSyncingStatus"
                        @click="syncMidtransStatus('manual_check', false)"
                        class="inline-flex h-9 items-center justify-center rounded-full border border-[#5A4300]/30 bg-white px-3.5 text-[11px] font-extrabold text-[#5A4300] transition hover:bg-[#FBFAF8] disabled:opacity-50"
                    >
                        {{ isSyncingStatus ? 'Mengecek...' : 'Cek Status Bayar' }}
                    </button>

                    <button
                        type="button"
                        :disabled="isCancellingOrder"
                        @click="handleCancelPendingOrder"
                        class="inline-flex h-9 items-center justify-center rounded-full border border-[#E5AAA2] bg-[#FDECEC] px-3.5 text-[11px] font-extrabold text-[#7A1F14] transition hover:bg-[#F8D7D3] disabled:opacity-50"
                    >
                        {{ isCancellingOrder ? 'Membatalkan...' : 'Batalkan' }}
                    </button>
                </div>
            </div>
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
                        {{
                            paymentFailedMessage ||
                            'Pembayaran belum berhasil diselesaikan. Alokasi stok produk telah dikembalikan secara otomatis.'
                        }}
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
                                        :disabled="isOrderPaid || Boolean(currentOrder)"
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
                                        :disabled="isOrderPaid || Boolean(currentOrder)"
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
                                    :disabled="isOrderPaid || Boolean(currentOrder)"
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
                                    :disabled="isOrderPaid || Boolean(currentOrder)"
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
                                    <td colspan="4" class="px-[18px] py-10 text-center text-[12px] text-[#4A5F62]">
                                        <p class="font-semibold text-[#14282B]">
                                            Belum ada produk di keranjang belanja Anda.
                                        </p>
                                        <p class="mt-1 text-[11px] text-[#4A5F62]">
                                            Pilih produk hasil laut segar dari katalog terlebih dahulu sebelum melakukan checkout.
                                        </p>
                                        <Link
                                            :href="route('customer.katalog')"
                                            class="mt-4 inline-flex h-9 items-center justify-center rounded-full bg-[#C2410C] px-5 text-[11px] font-extrabold text-white transition hover:bg-[#a63608]"
                                        >
                                            Pilih Produk di Katalog
                                        </Link>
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
                        <div>
                            <span class="text-[#4A5F62]">Biaya pengiriman</span>
                            <span class="block text-[10px] text-[#78898B]">
                                {{ formatRupiah(shippingRatePerKg) }}/Kg × {{ formatKg(totalWeightKg) }}
                            </span>
                        </div>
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

                <!-- Tombol Utama Pembayaran Midtrans / Bayar Ulang / Lunas -->
                <button
                    v-if="!isOrderPaid"
                    type="button"
                    :disabled="isProcessing || displayedItems.length === 0 || previewState === 'stock_error'"
                    @click="handlePayNow"
                    class="flex h-[52px] w-full items-center justify-center gap-2 rounded-full bg-[#C2410C] px-5 text-[12px] font-extrabold text-white shadow-[0px_8px_18px_rgba(194,65,12,0.16)] transition hover:bg-[#a63608] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span v-if="isProcessing">Menghubungi Midtrans...</span>
                    <span v-else-if="currentOrder?.status === 'batal' || previewState === 'payment_failed'">
                        Coba Bayar Ulang
                    </span>
                    <span v-else-if="currentOrder?.status === 'menunggu_pembayaran'">
                        Buka Pembayaran Midtrans
                    </span>
                    <span v-else>Lanjut ke Pembayaran</span>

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
                    <span>Pembayaran resmi melalui Midtrans Sandbox</span>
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
    </CustomerLayout>
</template>
