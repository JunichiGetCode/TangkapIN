<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    payouts: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            from: 0,
            to: 0,
            total: 0,
            current_page: 1,
            last_page: 1,
            prev_page_url: null,
            next_page_url: null,
        }),
    },
    summary: {
        type: Object,
        default: () => ({
            pendingCount: 0,
            pendingAmount: 0,
            pendingAmountFormatted: 'Rp 0',
            disbursedThisMonth: 0,
            disbursedThisMonthFormatted: 'Rp 0',
            paidOrdersCount: 0,
        }),
    },
    counts: {
        type: Object,
        default: () => ({
            all: 0,
            menunggu: 0,
            disetujui: 0,
            ditolak: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            status: 'all',
            search: '',
        }),
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success || null);
const flashError = computed(() => page.props.flash?.error || null);
const showFlash = ref(false);

watch(
    () => [flashSuccess.value, flashError.value],
    ([s, e]) => {
        if (s || e) {
            showFlash.value = true;
            setTimeout(() => {
                showFlash.value = false;
            }, 5000);
        }
    },
    { immediate: true }
);

const currentStatus = ref(props.filters.status || 'all');
const searchQuery = ref(props.filters.search || '');
let searchTimer = null;
let pollTimer = null;

watch(
    () => props.filters,
    (newFilters) => {
        currentStatus.value = newFilters?.status || 'all';
        searchQuery.value = newFilters?.search || '';
    },
    { deep: true }
);

const statusFilters = [
    { key: 'all', label: 'Semua' },
    { key: 'menunggu', label: 'Menunggu' },
    { key: 'disetujui', label: 'Disetujui/Dicairkan' },
    { key: 'ditolak', label: 'Ditolak' },
];

const applyFilters = () => {
    router.get(
        route('admin.penarikan.index'),
        {
            status: currentStatus.value !== 'all' ? currentStatus.value : undefined,
            search: searchQuery.value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const selectStatus = (status) => {
    currentStatus.value = status;
    applyFilters();
};

const onSearchInput = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        applyFilters();
    }, 300);
};

const resetFilters = () => {
    currentStatus.value = 'all';
    searchQuery.value = '';
    applyFilters();
};

// Modal Tinjau / Verifikasi
const selectedPayout = ref(null);
const actionMode = ref('approve'); // 'approve' | 'reject'
const proofPreviewUrl = ref(null);
const proofFileName = ref('');
const copiedAccount = ref(false);

const approveForm = useForm({
    transfer_proof: null,
    admin_notes: '',
});

const rejectForm = useForm({
    rejection_reason: '',
    admin_notes: '',
});

const openReviewModal = (payout) => {
    selectedPayout.value = payout;
    actionMode.value = 'approve';
    copiedAccount.value = false;
    approveForm.reset();
    approveForm.clearErrors();
    rejectForm.reset();
    rejectForm.clearErrors();
    clearProofPreview();
};

const closeReviewModal = () => {
    if (approveForm.processing || rejectForm.processing) return;
    selectedPayout.value = null;
    clearProofPreview();
};

const clearProofPreview = () => {
    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }
    proofFileName.value = '';
};

const onProofFileChange = (event) => {
    const file = event.target.files?.[0] || null;
    approveForm.transfer_proof = file;
    approveForm.clearErrors('transfer_proof');
    clearProofPreview();

    if (file) {
        proofFileName.value = file.name;
        if (file.type.startsWith('image/')) {
            proofPreviewUrl.value = URL.createObjectURL(file);
        }
    }
};

const copyAccountNumber = async (accountNumber) => {
    try {
        await navigator.clipboard.writeText(accountNumber);
        copiedAccount.value = true;
        setTimeout(() => {
            copiedAccount.value = false;
        }, 2000);
    } catch {
        copiedAccount.value = false;
    }
};

const submitApprove = () => {
    if (!selectedPayout.value) return;
    approveForm
        .transform((data) => ({
            ...data,
            _method: 'patch',
        }))
        .post(route('admin.penarikan.approve', selectedPayout.value.payout_id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                selectedPayout.value = null;
                clearProofPreview();
                approveForm.reset();
            },
        });
};

const submitReject = () => {
    if (!selectedPayout.value) return;
    rejectForm.patch(route('admin.penarikan.reject', selectedPayout.value.payout_id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedPayout.value = null;
            rejectForm.reset();
        },
    });
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'menunggu':
            return 'bg-[#FFF2D6] text-[#8A6118]';
        case 'disetujui':
            return 'bg-[#E5F3E9] text-[#25734C]';
        case 'ditolak':
            return 'bg-[#FBE8E4] text-[#A33B2C]';
        default:
            return 'bg-[#F3F2EE] text-[#4A5F62]';
    }
};

const paginationNumbers = computed(() => {
    const links = props.payouts?.links || [];
    return links.filter((link) => {
        const clean = String(link.label || '').replace(/&laquo;|&raquo;/g, '').trim();
        return /^\d+$/.test(clean) || clean === '...';
    });
});

// Sinkronkan selectedPayout jika data berubah saat polling
watch(
    () => props.payouts?.data,
    (rows) => {
        if (!selectedPayout.value || !Array.isArray(rows)) return;
        const updated = rows.find((item) => item.payout_id === selectedPayout.value.payout_id);
        if (updated) {
            selectedPayout.value = updated;
        }
    }
);

onMounted(() => {
    pollTimer = setInterval(() => {
        if (document.visibilityState === 'visible' && !selectedPayout.value) {
            router.reload({
                only: ['payouts', 'summary', 'counts', 'notifications'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 15000);
});

onUnmounted(() => {
    clearTimeout(searchTimer);
    clearInterval(pollTimer);
    clearProofPreview();
});
</script>

<template>
    <Head title="Transaksi Admin - Pencairan Dana Nelayan" />

    <AdminLayout activeMenu="penarikan" :showHeaderSearch="false">
        <template #header-title>
            <div class="flex items-center gap-2 text-[11px] font-bold text-[#4A5F62]">
                <span>Admin</span>
                <span class="text-[#A7AFAE]">/</span>
                <span class="text-[#16363A]">Transaksi &amp; Pencairan Dana</span>
            </div>
        </template>

        <div class="mx-auto max-w-[1180px] text-[#16363A]">
            <!-- Flash Toast -->
            <transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition ease-in duration-150"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="showFlash && (flashSuccess || flashError)"
                    class="mb-5 flex items-center justify-between rounded-[16px] border px-4 py-3 text-[12px] font-semibold shadow-sm"
                    :class="
                        flashError
                            ? 'border-[#F3C5BD] bg-[#FBE8E4] text-[#A33B2C]'
                            : 'border-[#94C5A1] bg-[#E5F3E9] text-[#14532D]'
                    "
                >
                    <span>{{ flashError || flashSuccess }}</span>
                    <button
                        type="button"
                        @click="showFlash = false"
                        class="ml-4 text-[11px] font-extrabold opacity-70 hover:opacity-100"
                    >
                        Tutup
                    </button>
                </div>
            </transition>

            <!-- Header Section (Matching Figma: TRANSAKSI / Transaksi Admin) -->
            <div class="border-b border-[#DFE4E2] pb-6">
                <p class="text-[10px] font-bold uppercase tracking-[1.4px] text-[#CE420E]">
                    TRANSAKSI
                </p>
                <div class="mt-1.5 flex flex-wrap items-center gap-3">
                    <h1 class="text-[27px] font-bold tracking-[-0.7px] text-[#16363A]">
                        Transaksi Admin
                    </h1>
                    <span
                        v-if="summary.pendingCount > 0"
                        class="inline-flex min-h-[28px] items-center rounded-full bg-[#F9E5DE] px-3 text-[10px] font-bold text-[#B6380C]"
                    >
                        {{ summary.pendingCount }} pengajuan baru
                    </span>
                    <span
                        v-else
                        class="inline-flex min-h-[28px] items-center rounded-full bg-[#E5F3E9] px-3 text-[10px] font-bold text-[#25734C]"
                    >
                        Semua pengajuan terproses
                    </span>
                </div>
                <p class="mt-1.5 text-[12px] text-[#718083]">
                    Kelola pesanan masuk dan pencairan dana nelayan.
                </p>
            </div>

            <!-- Tabs Bar (Pesanan Masuk | Pencairan Dana) -->
            <div class="flex items-end gap-3 border-b border-[#DFE4E2]">
                <Link
                    :href="route('admin.pesanan.index')"
                    class="relative flex min-h-[54px] min-w-[170px] items-center justify-center gap-2 px-4 text-[12px] font-bold text-[#718083] transition hover:text-[#16363A]"
                >
                    <span>Pesanan Masuk</span>
                    <span
                        v-if="summary.paidOrdersCount > 0"
                        class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-[#E5F3E9] px-1.5 text-[10px] font-bold text-[#25734C]"
                    >
                        {{ summary.paidOrdersCount }}
                    </span>
                </Link>

                <button
                    type="button"
                    class="relative flex min-h-[54px] min-w-[170px] items-center justify-center gap-2 px-4 text-[12px] font-bold text-[#CE420E]"
                >
                    <span>Pencairan Dana</span>
                    <span
                        class="inline-flex h-6 min-w-[24px] items-center justify-center rounded-full bg-[#F9E5DE] px-1.5 text-[10px] font-bold text-[#B6380C]"
                    >
                        {{ summary.pendingCount }}
                    </span>
                    <span class="absolute bottom-0 left-4 right-4 h-[3px] rounded-t-full bg-[#CE420E]"></span>
                </button>
            </div>

            <!-- 3 Summary KPI Cards -->
            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                <!-- Card 1: Menunggu Konfirmasi -->
                <div
                    class="flex min-h-[112px] items-center gap-3.5 rounded-[22px] border border-[#DFE4E2] bg-white p-5 shadow-[0px_10px_30px_rgba(15,55,57,0.06)]"
                >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[13px] bg-[#FFF2D6] text-[#8A6118]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-[#718083]">Menunggu Konfirmasi</p>
                        <p class="mt-1 text-[20px] font-bold leading-7 text-[#16363A]">
                            {{ summary.pendingCount }} pengajuan
                        </p>
                    </div>
                </div>

                <!-- Card 2: Total Dana Menunggu -->
                <div
                    class="flex min-h-[112px] items-center gap-3.5 rounded-[22px] border border-[#DFE4E2] bg-white p-5 shadow-[0px_10px_30px_rgba(15,55,57,0.06)]"
                >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[13px] bg-[#DEEBEA] text-[#1A5052]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 0 1 5.5 5h13A2.5 2.5 0 0 1 21 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5v-9Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 12h5" />
                            <circle cx="16.5" cy="12" r="1" fill="currentColor" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-[#718083]">Total Dana Menunggu (Rp)</p>
                        <p class="mt-1 text-[20px] font-bold leading-7 text-[#16363A]">
                            {{ summary.pendingAmountFormatted }}
                        </p>
                    </div>
                </div>

                <!-- Card 3: Dicairkan Bulan Ini -->
                <div
                    class="flex min-h-[112px] items-center gap-3.5 rounded-[22px] border border-[#DFE4E2] bg-white p-5 shadow-[0px_10px_30px_rgba(15,55,57,0.06)]"
                >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[13px] bg-[#DEEBEA] text-[#1A5052]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-[#718083]">Dicairkan Bulan Ini (Rp)</p>
                        <p class="mt-1 text-[20px] font-bold leading-7 text-[#16363A]">
                            {{ summary.disbursedThisMonthFormatted }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Toolbar: Search + Status Filter Pills -->
            <div class="mt-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <label class="relative flex h-[46px] w-full items-center rounded-full border border-[#DFE4E2] bg-white px-4 lg:w-[340px]">
                    <svg
                        class="h-[18px] w-[18px] shrink-0 text-[#718083]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        viewBox="0 0 24 24"
                    >
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                    </svg>
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama nelayan atau ID ..."
                        @input="onSearchInput"
                        class="w-full border-0 bg-transparent pl-2.5 text-[12px] font-medium text-[#16363A] placeholder:text-[#718083] focus:outline-none focus:ring-0"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        @click="searchQuery = ''; applyFilters()"
                        class="ml-1 text-[11px] font-bold text-[#718083] hover:text-[#16363A]"
                    >
                        ×
                    </button>
                </label>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="filter in statusFilters"
                        :key="filter.key"
                        type="button"
                        @click="selectStatus(filter.key)"
                        class="inline-flex h-[40px] items-center gap-1.5 rounded-full border px-4 text-[11px] font-bold transition"
                        :class="
                            currentStatus === filter.key
                                ? 'border-[#123F43] bg-[#123F43] text-white shadow-sm'
                                : 'border-[#DFE4E2] bg-white text-[#718083] hover:border-[#123F43]/40 hover:text-[#16363A]'
                        "
                    >
                        <span>{{ filter.label }}</span>
                        <span
                            class="rounded-full px-1.5 py-0.5 text-[9px] font-extrabold"
                            :class="
                                currentStatus === filter.key
                                    ? 'bg-white/20 text-white'
                                    : 'bg-[#F4F1EC] text-[#718083]'
                            "
                        >
                            {{ counts[filter.key] ?? 0 }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- FundsTable Card -->
            <div
                class="mt-5 overflow-hidden rounded-[22px] border border-[#DFE4E2] bg-white shadow-[0px_10px_30px_rgba(15,55,57,0.06)]"
            >
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] border-collapse text-left">
                        <thead>
                            <tr class="border-b border-[#DFE4E2] bg-[#F4F1EC]">
                                <th class="px-5 py-4 text-[10px] font-bold uppercase tracking-[0.4px] text-[#718083]">
                                    ID Pengajuan
                                </th>
                                <th class="px-5 py-4 text-[10px] font-bold uppercase tracking-[0.4px] text-[#718083]">
                                    Nelayan
                                </th>
                                <th class="px-5 py-4 text-[10px] font-bold uppercase tracking-[0.4px] text-[#718083]">
                                    Tanggal Pengajuan
                                </th>
                                <th class="px-5 py-4 text-[10px] font-bold uppercase tracking-[0.4px] text-[#718083]">
                                    Nominal (Rp)
                                </th>
                                <th class="px-5 py-4 text-[10px] font-bold uppercase tracking-[0.4px] text-[#718083]">
                                    Rekening Tujuan
                                </th>
                                <th class="px-5 py-4 text-[10px] font-bold uppercase tracking-[0.4px] text-[#718083]">
                                    Status
                                </th>
                                <th class="px-5 py-4 text-right text-[10px] font-bold uppercase tracking-[0.4px] text-[#718083]">
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody v-if="payouts.data && payouts.data.length > 0" class="divide-y divide-[#ECEAE4]">
                            <tr
                                v-for="item in payouts.data"
                                :key="item.payout_id"
                                class="transition hover:bg-[#FAF9F6]"
                            >
                                <td class="px-5 py-4 text-[12px] font-bold text-[#16363A]">
                                    {{ item.display_code }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#DEEBEA] text-[10px] font-bold text-[#1A5052]"
                                        >
                                            {{ item.nelayan.initials }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-[12px] font-semibold text-[#16363A]">
                                                {{ item.nelayan.name }}
                                            </p>
                                            <p class="truncate text-[10px] text-[#718083]">
                                                {{ item.account_holder_name }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-[11px] font-medium text-[#718083]">
                                    {{ item.requested_at_formatted }}
                                </td>
                                <td class="px-5 py-4 text-[12px] font-bold text-[#16363A]">
                                    {{ item.amount_formatted }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="text-[11px] font-semibold text-[#16363A]">
                                        {{ item.masked_account }}
                                    </span>
                                    <p class="text-[10px] text-[#718083]">
                                        {{ item.method_label }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex min-h-[28px] items-center rounded-full px-3 text-[10px] font-bold"
                                        :class="statusBadgeClass(item.status)"
                                    >
                                        {{ item.status_label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <button
                                        type="button"
                                        @click="openReviewModal(item)"
                                        class="inline-flex min-h-[36px] items-center justify-center rounded-full border border-[#DFE4E2] bg-white px-4 text-[11px] font-bold text-[#123F43] transition hover:border-[#123F43] hover:bg-[#123F43] hover:text-white"
                                    >
                                        {{ item.status === 'menunggu' ? 'Tinjau' : 'Detail' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>

                        <!-- Empty State -->
                        <tbody v-else>
                            <tr>
                                <td colspan="7" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F4F1EC] text-[#718083]">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 0 1 5.5 5h13A2.5 2.5 0 0 1 21 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5v-9Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18" />
                                            </svg>
                                        </div>
                                        <p class="mt-3 text-[13px] font-bold text-[#16363A]">
                                            Belum ada pengajuan pencairan dana
                                        </p>
                                        <p class="mt-1 text-[11px] text-[#718083]">
                                            Pengajuan penarikan saldo dari nelayan akan tampil di sini sesuai filter yang dipilih.
                                        </p>
                                        <button
                                            v-if="currentStatus !== 'all' || searchQuery"
                                            type="button"
                                            @click="resetFilters"
                                            class="mt-4 rounded-full bg-[#123F43] px-4 py-2 text-[11px] font-bold text-white hover:bg-[#0F2F33]"
                                        >
                                            Reset Filter
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div
                    v-if="payouts.total > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-[#DFE4E2] px-5 py-4 sm:flex-row"
                >
                    <p class="text-[11px] font-medium text-[#718083]">
                        Menampilkan {{ payouts.from || 0 }}–{{ payouts.to || 0 }} dari {{ payouts.total }} pengajuan
                    </p>

                    <div class="flex items-center gap-2">
                        <Link
                            v-if="payouts.prev_page_url"
                            :href="payouts.prev_page_url"
                            preserve-scroll
                            preserve-state
                            class="inline-flex h-9 items-center rounded-full border border-[#DFE4E2] bg-white px-4 text-[11px] font-bold text-[#123F43] transition hover:border-[#123F43]"
                        >
                            Sebelumnya
                        </Link>
                        <span
                            v-else
                            class="inline-flex h-9 cursor-not-allowed items-center rounded-full border border-[#DFE4E2] bg-[#FAF9F6] px-4 text-[11px] font-bold text-[#A7AFAE]"
                        >
                            Sebelumnya
                        </span>

                        <template v-for="(link, index) in paginationNumbers" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                preserve-state
                                class="inline-flex h-9 min-w-[36px] items-center justify-center rounded-full border px-3 text-[11px] font-bold transition"
                                :class="
                                    link.active
                                        ? 'border-[#123F43] bg-[#123F43] text-white'
                                        : 'border-[#DFE4E2] bg-white text-[#718083] hover:border-[#123F43] hover:text-[#16363A]'
                                "
                            >
                                {{ link.label }}
                            </Link>
                            <span
                                v-else
                                class="inline-flex h-9 min-w-[36px] items-center justify-center text-[11px] font-bold text-[#718083]"
                            >
                                {{ link.label }}
                            </span>
                        </template>

                        <Link
                            v-if="payouts.next_page_url"
                            :href="payouts.next_page_url"
                            preserve-scroll
                            preserve-state
                            class="inline-flex h-9 items-center rounded-full border border-[#DFE4E2] bg-white px-4 text-[11px] font-bold text-[#123F43] transition hover:border-[#123F43]"
                        >
                            Selanjutnya
                        </Link>
                        <span
                            v-else
                            class="inline-flex h-9 cursor-not-allowed items-center rounded-full border border-[#DFE4E2] bg-[#FAF9F6] px-4 text-[11px] font-bold text-[#A7AFAE]"
                        >
                            Selanjutnya
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tinjau & Proses Pencairan -->
        <div
            v-if="selectedPayout"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2F33]/50 p-4 backdrop-blur-[2px]"
            @click.self="closeReviewModal"
        >
            <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-[24px] border border-[#DFE4E2] bg-white p-6 shadow-2xl">
                <!-- Modal Header -->
                <div class="flex items-start justify-between gap-4 border-b border-[#ECEAE4] pb-4">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span class="text-[10px] font-bold uppercase tracking-[1.2px] text-[#CE420E]">
                                VERIFIKASI PENCAIRAN
                            </span>
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                :class="statusBadgeClass(selectedPayout.status)"
                            >
                                {{ selectedPayout.status_label }}
                            </span>
                        </div>
                        <h2 class="mt-1 text-[20px] font-bold text-[#16363A]">
                            Pengajuan {{ selectedPayout.display_code }}
                        </h2>
                        <p class="text-[11px] text-[#718083]">
                            Diajukan pada {{ selectedPayout.requested_at_formatted }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="closeReviewModal"
                        class="flex h-9 w-9 items-center justify-center rounded-full border border-[#DFE4E2] text-[#718083] transition hover:bg-[#F4F1EC] hover:text-[#16363A]"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Payout Details Summary -->
                <div class="mt-5 grid grid-cols-1 gap-4 rounded-[18px] border border-[#ECEAE4] bg-[#FAF9F6] p-4 sm:grid-cols-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-[#718083]">Nelayan</p>
                        <p class="mt-1 text-[13px] font-bold text-[#16363A]">{{ selectedPayout.nelayan.name }}</p>
                        <p class="text-[11px] text-[#718083]">{{ selectedPayout.nelayan.email }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-[#718083]">Nominal Penarikan</p>
                        <p class="mt-1 text-[20px] font-extrabold text-[#CE420E]">
                            {{ selectedPayout.amount_formatted }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-[#718083]">Metode &amp; Tujuan</p>
                        <p class="mt-1 text-[12px] font-bold text-[#16363A]">
                            {{ selectedPayout.provider_name }} ({{ selectedPayout.method_label }})
                        </p>
                        <p class="text-[11px] text-[#718083]">a.n. {{ selectedPayout.account_holder_name }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-[#718083]">Nomor Rekening / Akun</p>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="font-mono text-[13px] font-bold text-[#16363A]">
                                {{ selectedPayout.account_number }}
                            </span>
                            <button
                                type="button"
                                @click="copyAccountNumber(selectedPayout.account_number)"
                                class="rounded-full border border-[#DFE4E2] bg-white px-2.5 py-0.5 text-[10px] font-bold text-[#123F43] hover:bg-[#123F43] hover:text-white"
                            >
                                {{ copiedAccount ? 'Tersalin' : 'Salin' }}
                            </button>
                        </div>
                    </div>
                    <div v-if="selectedPayout.nelayan_notes" class="sm:col-span-2">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-[#718083]">Catatan Nelayan</p>
                        <p class="mt-1 rounded-xl bg-white p-2.5 text-[11px] text-[#16363A] border border-[#ECEAE4]">
                            {{ selectedPayout.nelayan_notes }}
                        </p>
                    </div>
                </div>

                <!-- Pending Action Controls (Approve vs Reject) -->
                <div v-if="selectedPayout.status === 'menunggu'" class="mt-5">
                    <div class="grid grid-cols-2 gap-2 rounded-2xl bg-[#F4F1EC] p-1">
                        <button
                            type="button"
                            @click="actionMode = 'approve'"
                            class="rounded-xl py-2.5 text-[12px] font-bold transition"
                            :class="
                                actionMode === 'approve'
                                    ? 'bg-[#123F43] text-white shadow-sm'
                                    : 'text-[#718083] hover:text-[#16363A]'
                            "
                        >
                            Setujui &amp; Unggah Bukti Transfer
                        </button>
                        <button
                            type="button"
                            @click="actionMode = 'reject'"
                            class="rounded-xl py-2.5 text-[12px] font-bold transition"
                            :class="
                                actionMode === 'reject'
                                    ? 'bg-[#A33B2C] text-white shadow-sm'
                                    : 'text-[#718083] hover:text-[#16363A]'
                            "
                        >
                            Tolak &amp; Kembalikan Saldo
                        </button>
                    </div>

                    <!-- Approve Form -->
                    <form v-if="actionMode === 'approve'" @submit.prevent="submitApprove" class="mt-4 space-y-4">
                        <div>
                            <label class="block text-[11px] font-bold text-[#16363A]">
                                Bukti Transfer <span class="text-[#CE420E]">*</span>
                            </label>
                            <p class="mt-0.5 text-[10px] text-[#718083]">
                                Unggah struk atau tangkapan layar transfer (JPG, PNG, WEBP, atau PDF, maks. 4 MB).
                            </p>
                            <label
                                class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#DFE4E2] bg-[#FAF9F6] px-4 py-6 text-center transition hover:border-[#123F43]"
                            >
                                <input
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                                    class="hidden"
                                    @change="onProofFileChange"
                                />
                                <template v-if="proofPreviewUrl">
                                    <img
                                        :src="proofPreviewUrl"
                                        alt="Pratinjau bukti transfer"
                                        class="max-h-44 rounded-xl border border-[#DFE4E2] object-contain"
                                    />
                                    <span class="mt-2 text-[11px] font-bold text-[#123F43]">
                                        {{ proofFileName }} (Klik untuk ganti)
                                    </span>
                                </template>
                                <template v-else-if="proofFileName">
                                    <span class="rounded-full bg-[#DEEBEA] px-3 py-1 text-[11px] font-bold text-[#1A5052]">
                                        {{ proofFileName }}
                                    </span>
                                    <span class="mt-1.5 text-[10px] text-[#718083]">Klik untuk mengganti berkas</span>
                                </template>
                                <template v-else>
                                    <svg class="h-7 w-7 text-[#718083]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                    </svg>
                                    <span class="mt-2 text-[12px] font-bold text-[#16363A]">
                                        Pilih berkas bukti transfer
                                    </span>
                                    <span class="mt-0.5 text-[10px] text-[#718083]">JPG, PNG, WEBP, atau PDF hingga 4 MB</span>
                                </template>
                            </label>
                            <p v-if="approveForm.errors.transfer_proof" class="mt-1.5 text-[11px] font-semibold text-[#A33B2C]">
                                {{ approveForm.errors.transfer_proof }}
                            </p>
                            <p v-if="approveForm.errors.status" class="mt-1.5 text-[11px] font-semibold text-[#A33B2C]">
                                {{ approveForm.errors.status }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-[#16363A]">
                                Catatan Admin (Opsional)
                            </label>
                            <textarea
                                v-model="approveForm.admin_notes"
                                rows="2"
                                placeholder="Contoh: Transfer via BCA Virtual selesai pukul 10:15 WIB."
                                class="mt-1.5 w-full rounded-xl border border-[#DFE4E2] px-3.5 py-2.5 text-[12px] text-[#16363A] placeholder:text-[#718083] focus:border-[#123F43] focus:outline-none focus:ring-1 focus:ring-[#123F43]"
                            ></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button
                                type="button"
                                @click="closeReviewModal"
                                class="rounded-full border border-[#DFE4E2] px-5 py-2.5 text-[12px] font-bold text-[#718083] hover:text-[#16363A]"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="approveForm.processing"
                                class="rounded-full bg-[#123F43] px-6 py-2.5 text-[12px] font-bold text-white shadow-sm transition hover:bg-[#0F2F33] disabled:opacity-60"
                            >
                                {{ approveForm.processing ? 'Memproses...' : 'Setujui & Tandai Dicairkan' }}
                            </button>
                        </div>
                    </form>

                    <!-- Reject Form -->
                    <form v-else @submit.prevent="submitReject" class="mt-4 space-y-4">
                        <div class="rounded-2xl border border-[#F3C5BD] bg-[#FBE8E4]/60 p-3.5 text-[11px] text-[#A33B2C]">
                            Menolak pengajuan ini akan otomatis mengembalikan dana sebesar
                            <strong>{{ selectedPayout.amount_formatted }}</strong> ke saldo aktif tersedia milik
                            <strong>{{ selectedPayout.nelayan.name }}</strong>.
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-[#16363A]">
                                Alasan Penolakan <span class="text-[#CE420E]">*</span>
                            </label>
                            <textarea
                                v-model="rejectForm.rejection_reason"
                                rows="3"
                                required
                                placeholder="Contoh: Nomor rekening tujuan tidak sesuai dengan nama pemilik rekening."
                                class="mt-1.5 w-full rounded-xl border border-[#DFE4E2] px-3.5 py-2.5 text-[12px] text-[#16363A] placeholder:text-[#718083] focus:border-[#A33B2C] focus:outline-none focus:ring-1 focus:ring-[#A33B2C]"
                            ></textarea>
                            <p v-if="rejectForm.errors.rejection_reason" class="mt-1.5 text-[11px] font-semibold text-[#A33B2C]">
                                {{ rejectForm.errors.rejection_reason }}
                            </p>
                            <p v-if="rejectForm.errors.status" class="mt-1.5 text-[11px] font-semibold text-[#A33B2C]">
                                {{ rejectForm.errors.status }}
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button
                                type="button"
                                @click="closeReviewModal"
                                class="rounded-full border border-[#DFE4E2] px-5 py-2.5 text-[12px] font-bold text-[#718083] hover:text-[#16363A]"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="rejectForm.processing"
                                class="rounded-full bg-[#A33B2C] px-6 py-2.5 text-[12px] font-bold text-white shadow-sm transition hover:bg-[#8A2F23] disabled:opacity-60"
                            >
                                {{ rejectForm.processing ? 'Memproses...' : 'Tolak & Kembalikan Saldo' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Already Processed Info (Approved / Rejected) -->
                <div v-else class="mt-5 space-y-4">
                    <div class="rounded-[18px] border border-[#ECEAE4] bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                            <span class="font-bold text-[#718083]">Diproses oleh</span>
                            <span class="font-bold text-[#16363A]">
                                {{ selectedPayout.processor_name || 'Admin' }} • {{ selectedPayout.processed_at_formatted || '-' }}
                            </span>
                        </div>

                        <div
                            v-if="selectedPayout.status === 'ditolak' && selectedPayout.rejection_reason"
                            class="mt-3 rounded-xl border border-[#F3C5BD] bg-[#FBE8E4] p-3 text-[12px] text-[#A33B2C]"
                        >
                            <p class="text-[10px] font-bold uppercase tracking-wide">Alasan Penolakan</p>
                            <p class="mt-1 font-medium">{{ selectedPayout.rejection_reason }}</p>
                        </div>

                        <div v-if="selectedPayout.admin_notes" class="mt-3 rounded-xl bg-[#FAF9F6] p-3 text-[12px] text-[#16363A]">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-[#718083]">Catatan Admin</p>
                            <p class="mt-1">{{ selectedPayout.admin_notes }}</p>
                        </div>

                        <div v-if="selectedPayout.transfer_proof_url" class="mt-4">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-[#718083]">Bukti Transfer</p>
                            <div class="mt-2 overflow-hidden rounded-2xl border border-[#DFE4E2] bg-[#FAF9F6] p-3">
                                <img
                                    v-if="selectedPayout.transfer_proof_is_image"
                                    :src="selectedPayout.transfer_proof_url"
                                    alt="Bukti transfer pencairan"
                                    class="mx-auto max-h-64 rounded-xl object-contain"
                                />
                                <div class="mt-2 flex justify-center">
                                    <a
                                        :href="selectedPayout.transfer_proof_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-[#DFE4E2] bg-white px-4 py-1.5 text-[11px] font-bold text-[#123F43] hover:bg-[#123F43] hover:text-white"
                                    >
                                        Buka Bukti Transfer
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="button"
                            @click="closeReviewModal"
                            class="rounded-full bg-[#123F43] px-6 py-2.5 text-[12px] font-bold text-white hover:bg-[#0F2F33]"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
