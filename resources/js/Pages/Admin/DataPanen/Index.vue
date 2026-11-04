<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    records: {
        type: Array,
        default: () => [],
    },
    totalCount: {
        type: Number,
        default: 0,
    },
    stats: {
        type: Object,
        default: () => ({
            totalWeight: '0 Kg',
            monthWeight: '0 Kg',
            activeNelayanCount: 0,
            speciesCaughtCount: 0,
            allCount: 0,
            unpublishedCount: 0,
            publishedCount: 0,
        }),
    },
    nelayanList: {
        type: Array,
        default: () => [],
    },
    speciesList: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            species_id: '',
            user_id: '',
            start_date: '',
            end_date: '',
            status: 'all',
        }),
    },
});

const page = usePage();

// Flash notification
const flashSuccess = computed(() => page.props.flash?.success || null);
const flashError = computed(() => page.props.flash?.error || null);
const showFlash = ref(false);

watch(
    () => [flashSuccess.value, flashError.value],
    ([s, e]) => {
        if (s || e) {
            showFlash.value = true;
            setTimeout(() => (showFlash.value = false), 4500);
        }
    },
    { immediate: true }
);

// Filters & Search
const search = ref(props.filters.search || '');
const filterSpecies = ref(props.filters.species_id || '');
const filterNelayan = ref(props.filters.user_id || '');
const filterStartDate = ref(props.filters.start_date || '');
const filterEndDate = ref(props.filters.end_date || '');
const filterStatus = ref(props.filters.status || 'all'); // US-07: 'all' | 'unpublished' | 'published'

let searchDebounce = null;

function applyFilters() {
    router.get(
        route('admin.panen.index'),
        {
            search: search.value || undefined,
            species_id: filterSpecies.value || undefined,
            user_id: filterNelayan.value || undefined,
            start_date: filterStartDate.value || undefined,
            end_date: filterEndDate.value || undefined,
            status: filterStatus.value !== 'all' ? filterStatus.value : undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
}

function setStatusTab(status) {
    filterStatus.value = status;
    applyFilters();
}

function onSearchInput() {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        applyFilters();
    }, 350);
}

function resetFilters() {
    search.value = '';
    filterSpecies.value = '';
    filterNelayan.value = '';
    filterStartDate.value = '';
    filterEndDate.value = '';
    filterStatus.value = 'all';
    applyFilters();
}

const hasActiveFilters = computed(() => {
    return (
        !!search.value ||
        !!filterSpecies.value ||
        !!filterNelayan.value ||
        !!filterStartDate.value ||
        !!filterEndDate.value ||
        filterStatus.value !== 'all'
    );
});

// Modal State: Create / Edit Panen
const showModal = ref(false);
const modalMode = ref('create'); // 'create' | 'edit'
const editingRecord = ref(null);

const now = new Date();

const todayDate = [
    now.getFullYear(),
    String(now.getMonth() + 1).padStart(2, '0'),
    String(now.getDate()).padStart(2, '0'),
].join('-');

const form = useForm({
    user_id: '',
    species_id: '',
    weight_kg: '',
    capture_date: todayDate,
});

function openCreateModal() {
    modalMode.value = 'create';
    editingRecord.value = null;
    form.reset();
    form.clearErrors();
    form.capture_date = todayDate;
    showModal.value = true;
}

function openEditModal(record) {
    modalMode.value = 'edit';
    editingRecord.value = record;
    form.user_id = record.user_id;
    form.species_id = record.species_id;
    form.weight_kg = record.weight_kg;
    form.capture_date = record.capture_date;
    form.clearErrors();
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    form.reset();
    form.clearErrors();
}

function submitForm() {
    if (modalMode.value === 'create') {
        form.post(route('admin.panen.store'), {
            onSuccess: () => closeModal(),
            preserveScroll: true,
        });
    } else {
        form.put(route('admin.panen.update', editingRecord.value.catch_id), {
            onSuccess: () => closeModal(),
            preserveScroll: true,
        });
    }
}

// Delete Confirmation
const showDeleteModal = ref(false);
const deletingRecord = ref(null);

function openDeleteModal(record) {
    deletingRecord.value = record;
    showDeleteModal.value = true;
}

function closeDeleteModal() {
    showDeleteModal.value = false;
    deletingRecord.value = null;
}

function confirmDelete() {
    if (!deletingRecord.value) return;
    router.delete(route('admin.panen.destroy', deletingRecord.value.catch_id), {
        onSuccess: () => closeDeleteModal(),
        preserveScroll: true,
    });
}

// US-07 AC 3: Modal Seleksi Tangkapan Layak Jual (Jadikan Produk)
const showProductModal = ref(false);
const selectedCatchForProduct = ref(null);

const productForm = useForm({
    price_per_kg: '',
    stock_kg: '',
    is_published: true,
});

function openMakeProductModal(record) {
    selectedCatchForProduct.value = record;
    productForm.clearErrors();

    if (record.product) {
        productForm.price_per_kg = record.product.price_per_kg;
        productForm.stock_kg = record.product.stock_kg;
        productForm.is_published = record.product.is_published;
    } else {
        productForm.price_per_kg = '';
        productForm.stock_kg = record.weight_kg; // default: berat panen
        productForm.is_published = true;
    }

    showProductModal.value = true;
}

function closeProductModal() {
    showProductModal.value = false;
    selectedCatchForProduct.value = null;
    productForm.reset();
    productForm.clearErrors();
}

function submitProductForm() {
    if (!selectedCatchForProduct.value) return;
    productForm.post(route('admin.panen.jadikan-produk', selectedCatchForProduct.value.catch_id), {
        onSuccess: () => closeProductModal(),
        preserveScroll: true,
    });
}

// US-09 (TAN-38): Publikasikan / batalkan publikasi produk ke etalase
const publishingId = ref(null);

function publishProduct(record) {
    if (!record.product || publishingId.value) return;
    if (!window.confirm(`Publikasikan ${record.species_name} ke etalase?`)) return;
    publishingId.value = record.catch_id;
    router.patch(route('admin.panen.publikasikan', record.catch_id), {}, {
        preserveScroll: true,
        onFinish: () => (publishingId.value = null),
    });
}

function unpublishProduct(record) {
    if (!record.product || publishingId.value) return;
    if (!window.confirm(`Batalkan publikasi ${record.species_name} dari etalase?`)) return;
    publishingId.value = record.catch_id;
    router.patch(route('admin.panen.batalkan-publikasi', record.catch_id), {}, {
        preserveScroll: true,
        onFinish: () => (publishingId.value = null),
    });
}

// Helper: Initials
function getInitials(name) {
    if (!name) return 'NL';
    return name
        .split(' ')
        .map((w) => w[0])
        .join('')
        .substring(0, 2)
        .toUpperCase();
}
</script>

<template>
    <Head title="Manajemen Data Panen & Seleksi Produk" />

    <AdminLayout activeMenu="panen">
        <template #header-title>
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-1.5 text-[11px] font-bold leading-4">
                <span class="text-[#4A5F62]">Admin</span>
                <span class="text-[#A7AFAE]">/</span>
                <span class="text-[#14282B]">Data Panen</span>
            </nav>
        </template>

        <!-- Flash notification banner -->
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-[-8px] opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showFlash && (flashSuccess || flashError)"
                class="mb-6 flex items-center gap-3 rounded-2xl border px-5 py-3.5 text-[12px] font-bold shadow-sm"
                :class="
                    flashSuccess
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        : 'border-red-200 bg-red-50 text-red-800'
                "
            >
                <svg
                    v-if="flashSuccess"
                    class="h-5 w-5 shrink-0 text-emerald-500"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                </svg>
                <svg
                    v-else
                    class="h-5 w-5 shrink-0 text-red-500"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"
                    />
                </svg>
                <span>{{ flashSuccess || flashError }}</span>
                <button
                    type="button"
                    class="ml-auto text-current opacity-60 transition hover:opacity-100"
                    @click="showFlash = false"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>
        </Transition>

        <!-- Page Header -->
        <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[28px] font-extrabold leading-[34px] tracking-[-0.7px] text-[#14282B]">
                    Data Panen Harian
                </h1>
                <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                    Catat hasil tangkapan nelayan dan seleksi stok yang melimpah & layak jual ke etalase
                </p>
            </div>

            <!-- Action Button -->
            <button
                id="btn-catat-panen"
                type="button"
                class="inline-flex items-center gap-2 rounded-full bg-[#C2410C] px-5 py-3 text-[11px] font-extrabold text-white shadow-sm transition-all duration-200 hover:bg-[#a3360a] hover:shadow-md active:scale-[0.98]"
                @click="openCreateModal"
            >
                <svg
                    class="h-4 w-4"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    viewBox="0 0 24 24"
                >
                    <line x1="12" y1="5" x2="12" y2="19" />
                    <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                <span>Catat Panen Baru</span>
            </button>
        </div>

        <!-- 4 Metric Cards -->
        <div class="mb-7 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Card 1: Total Panen Keseluruhan -->
            <div
                class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold tracking-[0.2px] text-[#738587] uppercase">
                        Total Panen Akumulasi
                    </span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0F2F33]/10 text-[#0F2F33]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M6 6v12a2 2 0 002 2h8a2 2 0 002-2V6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-[24px] font-extrabold tracking-tight text-[#14282B]">
                        {{ stats.totalWeight }}
                    </div>
                    <span class="text-[10px] font-medium text-[#4A5F62]">
                        Total tangkapan tercatat
                    </span>
                </div>
            </div>

            <!-- Card 2: Panen Bulan Ini -->
            <div
                class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold tracking-[0.2px] text-[#738587] uppercase">
                        Panen Bulan Ini
                    </span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#C2410C]/10 text-[#C2410C]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                            <line x1="16" y1="2" x2="16" y2="6" />
                            <line x1="8" y1="2" x2="8" y2="6" />
                            <line x1="3" y1="10" x2="21" y2="10" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-[24px] font-extrabold tracking-tight text-[#C2410C]">
                        {{ stats.monthWeight }}
                    </div>
                    <span class="text-[10px] font-medium text-[#4A5F62]">
                        Bulan berjalan
                    </span>
                </div>
            </div>

            <!-- Card 3: Nelayan Aktif Menyetor -->
            <div
                class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold tracking-[0.2px] text-[#738587] uppercase">
                        Nelayan Menyetor
                    </span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0F2F33]/10 text-[#0F2F33]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-[24px] font-extrabold tracking-tight text-[#14282B]">
                        {{ stats.activeNelayanCount }} <span class="text-[14px] font-semibold text-[#738587]">Orang</span>
                    </div>
                    <span class="text-[10px] font-medium text-[#4A5F62]">
                        Mitra yang sudah menyetor
                    </span>
                </div>
            </div>

            <!-- Card 4: Tangkapan Siap Seleksi (Belum Dipublikasikan) -->
            <div
                class="rounded-[18px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold tracking-[0.2px] text-[#738587] uppercase">
                        Siap Seleksi Jual
                    </span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-amber-800">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-[24px] font-extrabold tracking-tight text-amber-700">
                        {{ stats.unpublishedCount }} <span class="text-[14px] font-semibold text-[#738587]">Tangkapan</span>
                    </div>
                    <span class="text-[10px] font-medium text-[#4A5F62]">
                        Belum dipublikasikan ke etalase
                    </span>
                </div>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div
            class="mb-6 rounded-[19px] border border-[#E4E0D8] bg-white p-5 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-center">
                <!-- Search Nelayan / Spesies -->
                <div class="lg:col-span-4">
                    <div
                        class="flex items-center gap-2.5 rounded-xl border border-[#E4E0D8] px-3.5 transition-colors focus-within:border-[#0F2F33]"
                        style="height: 44px"
                    >
                        <svg
                            class="h-4 w-4 shrink-0 text-[#728284]"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <circle cx="11" cy="11" r="7" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama nelayan atau spesies..."
                            class="h-full w-full border-0 bg-transparent text-[11px] font-semibold text-[#14282B] placeholder:text-[#14282B]/40 focus:outline-none focus:ring-0"
                            @input="onSearchInput"
                        />
                    </div>
                </div>

                <!-- Filter Spesies -->
                <div class="lg:col-span-3">
                    <select
                        v-model="filterSpecies"
                        class="h-[44px] w-full rounded-xl border border-[#E4E0D8] bg-white px-3 text-[11px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:ring-0"
                        @change="applyFilters"
                    >
                        <option value="">Semua Spesies Ikan</option>
                        <option v-for="sp in speciesList" :key="sp.species_id" :value="sp.species_id">
                            {{ sp.name }}
                        </option>
                    </select>
                </div>

                <!-- Filter Nelayan -->
                <div class="lg:col-span-3">
                    <select
                        v-model="filterNelayan"
                        class="h-[44px] w-full rounded-xl border border-[#E4E0D8] bg-white px-3 text-[11px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:ring-0"
                        @change="applyFilters"
                    >
                        <option value="">Semua Nelayan</option>
                        <option v-for="n in nelayanList" :key="n.user_id" :value="n.user_id">
                            {{ n.name }}
                        </option>
                    </select>
                </div>

                <!-- Reset Filter Button -->
                <div class="lg:col-span-2 flex items-center justify-end">
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-[11px] font-bold text-red-700 transition hover:bg-red-100"
                        @click="resetFilters"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                        <span>Reset Filter</span>
                    </button>
                    <span v-else class="text-[11px] font-semibold text-[#738587]">
                        {{ records.length }} data panen
                    </span>
                </div>
            </div>
        </div>

        <!-- Main Catch Records Table Card -->
        <section
            class="overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
        >
            <!-- US-07 AC 1: Tabs Seleksi Hasil Tangkapan yang Belum Dipublikasikan -->
            <div class="flex items-center gap-2 border-b border-[#E4E0D8] px-6 pt-3 pb-0 overflow-x-auto">
                <button
                    type="button"
                    @click="setStatusTab('all')"
                    class="flex items-center gap-2 border-b-2 px-3 py-3 text-[12px] font-bold transition-colors whitespace-nowrap"
                    :class="filterStatus === 'all' ? 'border-[#C2410C] text-[#C2410C]' : 'border-transparent text-[#738587] hover:text-[#14282B]'"
                >
                    <span>Semua Tangkapan</span>
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] text-gray-700">
                        {{ stats.allCount ?? records.length }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="setStatusTab('unpublished')"
                    class="flex items-center gap-2 border-b-2 px-3 py-3 text-[12px] font-bold transition-colors whitespace-nowrap"
                    :class="filterStatus === 'unpublished' ? 'border-[#C2410C] text-[#C2410C]' : 'border-transparent text-[#738587] hover:text-[#14282B]'"
                >
                    <span>Belum Dipublikasikan (Layak Jual)</span>
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold text-amber-800">
                        {{ stats.unpublishedCount ?? 0 }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="setStatusTab('published')"
                    class="flex items-center gap-2 border-b-2 px-3 py-3 text-[12px] font-bold transition-colors whitespace-nowrap"
                    :class="filterStatus === 'published' ? 'border-[#C2410C] text-[#C2410C]' : 'border-transparent text-[#738587] hover:text-[#14282B]'"
                >
                    <span>Sudah di Etalase</span>
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800">
                        {{ stats.publishedCount ?? 0 }}
                    </span>
                </button>
            </div>

            <!-- Card Sub-Header Info -->
            <div class="flex items-center justify-between border-b border-[#E4E0D8]/60 px-6 py-3.5 bg-[#FAF9F6]">
                <div>
                    <h2 class="text-[13px] font-bold leading-5 text-[#14282B]">Daftar Setoran Panen</h2>
                    <p class="text-[10px] font-medium leading-4 text-[#4A5F62]">
                        {{ filterStatus === 'unpublished' ? 'Menampilkan tangkapan yang belum dipublikasikan dan siap diseleksi ke etalase toko' : 'Menampilkan seluruh catatan hasil panen harian nelayan' }}
                    </p>
                </div>
                <span class="text-[11px] font-semibold text-[#738587]">
                    Total: {{ records.length }} data
                </span>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-[#F3F2EE]">
                            <th class="w-[50px] px-5 py-3.5 text-[9px] font-extrabold uppercase tracking-[0.4px] text-[#4A5F62]">
                                No
                            </th>
                            <!-- US-07 AC 2: Tanggal tangkapan -->
                            <th class="w-[130px] px-5 py-3.5 text-[9px] font-extrabold uppercase tracking-[0.4px] text-[#4A5F62]">
                                Tanggal
                            </th>
                            <th class="w-[220px] px-5 py-3.5 text-[9px] font-extrabold uppercase tracking-[0.4px] text-[#4A5F62]">
                                Nelayan
                            </th>
                            <!-- US-07 AC 2: Spesies -->
                            <th class="w-[180px] px-5 py-3.5 text-[9px] font-extrabold uppercase tracking-[0.4px] text-[#4A5F62]">
                                Spesies Ikan
                            </th>
                            <!-- US-07 AC 2: Berat -->
                            <th class="w-[120px] px-5 py-3.5 text-[9px] font-extrabold uppercase tracking-[0.4px] text-[#4A5F62]">
                                Berat Panen
                            </th>
                            <th class="w-[180px] px-5 py-3.5 text-[9px] font-extrabold uppercase tracking-[0.4px] text-[#4A5F62]">
                                Status Etalase
                            </th>
                            <!-- US-07 AC 3: Aksi Seleksi Jadi Produk -->
                            <th class="w-[200px] px-5 py-3.5 text-[9px] font-extrabold uppercase tracking-[0.4px] text-[#4A5F62]">
                                Seleksi & Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in records"
                            :key="item.catch_id"
                            class="border-t border-[#E4E0D8] transition-colors duration-150 hover:bg-[#F6F4F0]/60"
                        >
                            <!-- No -->
                            <td class="px-5 py-4 text-[11px] font-semibold text-[#4A5F62]">
                                {{ String(item.index).padStart(2, '0') }}
                            </td>

                            <!-- US-07 AC 2: Tanggal -->
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#E4EDED]/70 px-2.5 py-1 text-[11px] font-bold text-[#0F2F33]">
                                    <svg class="h-3.5 w-3.5 text-[#0F2F33]/70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                        <line x1="16" y1="2" x2="16" y2="6" />
                                        <line x1="8" y1="2" x2="8" y2="6" />
                                        <line x1="3" y1="10" x2="21" y2="10" />
                                    </svg>
                                    {{ item.capture_date_formatted }}
                                </span>
                            </td>

                            <!-- Nelayan -->
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <div
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#0F2F33] text-[9px] font-extrabold text-white"
                                    >
                                        {{ getInitials(item.nelayan_name) }}
                                    </div>
                                    <div class="truncate">
                                        <div class="truncate text-[11px] font-bold text-[#14282B]">
                                            {{ item.nelayan_name }}
                                        </div>
                                        <div class="truncate text-[10px] text-[#738587]">
                                            {{ item.nelayan_email || 'Mitra Nelayan' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- US-07 AC 2: Spesies Ikan -->
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-[#C2410C]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a10 10 0 0 1 10 10c0 4.5-5 8-10 10S2 16.5 2 12A10 10 0 0 1 12 2z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] font-extrabold text-[#14282B]">
                                        {{ item.species_name }}
                                    </span>
                                </div>
                            </td>

                            <!-- US-07 AC 2: Berat Panen -->
                            <td class="px-5 py-4">
                                <div class="text-[12px] font-extrabold text-[#14282B]">
                                    {{ item.weight_formatted }}
                                </div>
                            </td>

                            <!-- Status Etalase -->
                            <td class="px-5 py-4">
                                <div v-if="item.is_published" class="flex flex-col gap-1">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 border border-emerald-200 w-fit">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Tayang di Etalase</span>
                                    </span>
                                    <span v-if="item.product" class="text-[10px] font-semibold text-[#4A5F62]">
                                        {{ item.product.price_formatted }}/Kg
                                    </span>
                                </div>
                                <div v-else-if="item.has_product" class="flex flex-col gap-1">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700 border border-blue-200 w-fit">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                        <span>Draf Produk</span>
                                    </span>
                                    <span class="text-[10px] text-[#738587]">Belum ditayangkan</span>
                                </div>
                                <div v-else>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 border border-amber-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        <span>Belum Di-listing</span>
                                    </span>
                                </div>
                            </td>

                            <!-- US-07 AC 3: Tombol Jadikan Produk & Aksi CRUD -->
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <!-- US-07 AC 3: Tombol Pilih untuk Jadikan Produk -->
                                    <button
                                        type="button"
                                        @click="openMakeProductModal(item)"
                                        class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-[11px] font-extrabold transition shadow-sm"
                                        :class="
                                            item.is_published
                                                ? 'bg-[#E4EDED] text-[#0F2F33] hover:bg-[#d5e2e2]'
                                                : 'bg-[#0F2F33] text-white hover:bg-[#18484e]'
                                        "
                                        :title="item.is_published ? 'Atur harga dan stok produk' : 'Seleksi hasil tangkapan ini untuk dijadikan produk etalase'"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                        </svg>
                                        <span>{{ item.is_published ? 'Atur Produk' : 'Jadikan Produk' }}</span>
                                    </button>

                                    <!-- US-09 (TAN-38): Publikasikan / Batalkan Publikasi -->
                                    <button
                                        v-if="item.has_product && !item.is_published"
                                        type="button"
                                        :disabled="publishingId === item.catch_id"
                                        @click="publishProduct(item)"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60"
                                        title="Tayangkan produk ini ke etalase"
                                    >
                                        <span>Publikasikan</span>
                                    </button>
                                    <button
                                        v-else-if="item.has_product && item.is_published"
                                        type="button"
                                        :disabled="publishingId === item.catch_id"
                                        @click="unpublishProduct(item)"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-red-200 bg-white px-3 py-1.5 text-[11px] font-extrabold text-red-600 shadow-sm transition hover:bg-red-50 disabled:opacity-60"
                                        title="Tarik produk dari etalase"
                                    >
                                        <span>Batalkan Publikasi</span>
                                    </button>

                                    <!-- Edit Button -->
                                    <button
                                        type="button"
                                        :title="'Ubah data panen ' + item.nelayan_name"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-[#4A5F62] transition hover:bg-[#E4EDED]"
                                        @click="openEditModal(item)"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" />
                                            <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                                        </svg>
                                    </button>

                                    <!-- Delete Button -->
                                    <button
                                        type="button"
                                        :title="'Hapus data panen ' + item.nelayan_name"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-[#4A5F62] transition hover:bg-red-50 hover:text-red-600"
                                        @click="openDeleteModal(item)"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <polyline points="3 6 5 6 21 6" />
                                            <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty State -->
                        <tr v-if="records.length === 0">
                            <td colspan="7" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#E4EDED]">
                                        <svg class="h-7 w-7 text-[#728284]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                        </svg>
                                    </div>
                                    <p class="text-[12px] font-bold text-[#14282B]">
                                        {{ hasActiveFilters ? 'Tidak ada hasil panen yang cocok dengan filter saat ini.' : 'Belum ada data setoran panen nelayan.' }}
                                    </p>
                                    <p class="text-[11px] text-[#738587]">
                                        {{ filterStatus === 'unpublished' ? 'Seluruh hasil tangkapan telah dipublikasikan ke etalase.' : 'Klik tombol "Catat Panen Baru" untuk menambahkan data tangkapan pertama.' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer -->
            <div class="flex items-center justify-between border-t border-[#E4E0D8] px-6 py-4">
                <span class="text-[10px] font-medium text-[#4A5F62]">
                    Total {{ records.length }} data panen tertampil
                </span>
            </div>
        </section>

        <!-- ============================================== -->
        <!-- US-07 AC 3: MODAL JADIKAN PRODUK ETALASE       -->
        <!-- ============================================== -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showProductModal && selectedCatchForProduct"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4"
                @click.self="closeProductModal"
            >
                <div class="w-full max-w-[500px] rounded-[22px] border border-[#E4E0D8] bg-white p-7 shadow-2xl">
                    <!-- Modal Header -->
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-[18px] font-extrabold tracking-[-0.3px] text-[#14282B]">
                                {{ selectedCatchForProduct.is_published ? 'Atur Produk Etalase' : 'Jadikan Produk Etalase' }}
                            </h3>
                            <p class="mt-0.5 text-[11px] font-medium text-[#4A5F62]">
                                Seleksi hasil tangkapan layak jual ini untuk ditawarkan kepada customer di etalase toko.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-[#728284] transition hover:bg-[#F3F2EE]"
                            @click="closeProductModal"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <line x1="18" y1="6" x2="6" y2="18" />
                                <line x1="6" y1="6" x2="18" y2="18" />
                            </svg>
                        </button>
                    </div>

                    <!-- Ringkasan Hasil Tangkapan yang Dipilih -->
                    <div class="mb-5 rounded-2xl border border-[#E4E0D8] bg-[#F6F4F0]/80 p-4">
                        <span class="block text-[9px] font-extrabold uppercase tracking-wider text-[#738587] mb-2.5">
                            Rincian Tangkapan Terpilih:
                        </span>
                        <div class="grid grid-cols-2 gap-3 text-[11px]">
                            <div>
                                <span class="text-[#738587] block text-[10px]">Spesies Ikan:</span>
                                <strong class="font-extrabold text-[#14282B] text-[12px]">
                                    {{ selectedCatchForProduct.species_name }}
                                </strong>
                            </div>
                            <div>
                                <span class="text-[#738587] block text-[10px]">Total Berat Panen:</span>
                                <strong class="font-extrabold text-[#0F2F33] text-[12px]">
                                    {{ selectedCatchForProduct.weight_formatted }}
                                </strong>
                            </div>
                            <div>
                                <span class="text-[#738587] block text-[10px]">Nelayan Penyetor:</span>
                                <span class="font-bold text-[#14282B]">
                                    {{ selectedCatchForProduct.nelayan_name }}
                                </span>
                            </div>
                            <div>
                                <span class="text-[#738587] block text-[10px]">Tanggal Panen:</span>
                                <span class="font-bold text-[#14282B]">
                                    {{ selectedCatchForProduct.capture_date_formatted }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Form Input Produk -->
                    <form @submit.prevent="submitProductForm" class="space-y-4">
                        <!-- Harga Jual per Kg -->
                        <div>
                            <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]">
                                Harga Jual per Kg (Rp) <span class="text-[#C2410C]">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[12px] font-bold text-[#738587]">
                                    Rp
                                </span>
                                <input
                                    v-model="productForm.price_per_kg"
                                    type="number"
                                    step="500"
                                    min="500"
                                    placeholder="Contoh: 35000"
                                    class="w-full rounded-xl border border-[#E4E0D8] bg-white pl-10 pr-4 py-2.5 text-[12px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                    :class="{ 'border-red-400 focus:border-red-400 focus:ring-red-400': productForm.errors.price_per_kg }"
                                />
                            </div>
                            <p v-if="productForm.errors.price_per_kg" class="mt-1 text-[10px] font-semibold text-red-600">
                                {{ productForm.errors.price_per_kg }}
                            </p>
                            <p class="mt-1 text-[10px] text-[#738587]">
                                Harga yang akan dibayar oleh pembeli saat berbelanja di etalase.
                            </p>
                        </div>

                        <!-- Stok Dijual (Kg) -->
                        <div>
                            <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]">
                                Stok Siap Jual (Kg) <span class="text-[#C2410C]">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    v-model="productForm.stock_kg"
                                    type="number"
                                    step="0.1"
                                    min="0.1"
                                    :max="selectedCatchForProduct.weight_kg"
                                    placeholder="Contoh: 45.0"
                                    class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 pr-10 text-[12px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                    :class="{ 'border-red-400 focus:border-red-400 focus:ring-red-400': productForm.errors.stock_kg }"
                                />
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-[11px] font-bold text-[#738587]">
                                    Kg
                                </span>
                            </div>
                            <p v-if="productForm.errors.stock_kg" class="mt-1 text-[10px] font-semibold text-red-600">
                                {{ productForm.errors.stock_kg }}
                            </p>
                            <p class="mt-1 text-[10px] text-[#738587]">
                                Maksimal stok: {{ selectedCatchForProduct.weight_formatted }} (sesuai total hasil panen).
                            </p>
                        </div>

                        <!-- Checkbox / Toggle Publikasikan Langsung -->
                        <div class="rounded-xl border border-[#E4E0D8] bg-[#FAF9F6] p-3.5 flex items-center gap-3">
                            <input
                                id="toggle-is-published"
                                v-model="productForm.is_published"
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-[#0F2F33] focus:ring-[#0F2F33]"
                            />
                            <label for="toggle-is-published" class="text-[11px] font-bold text-[#14282B] cursor-pointer">
                                Publikasikan langsung ke etalase publik (Siap dibeli customer)
                            </label>
                        </div>

                        <!-- Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-3">
                            <button
                                type="button"
                                class="rounded-full border border-[#E4E0D8] bg-white px-5 py-2.5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-[#F3F2EE]"
                                @click="closeProductModal"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-full bg-[#0F2F33] px-5 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-[#18484e] disabled:opacity-50"
                                :disabled="productForm.processing"
                            >
                                <svg
                                    v-if="productForm.processing"
                                    class="h-3.5 w-3.5 animate-spin"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                </svg>
                                <span>Simpan & Jadikan Produk</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>

        <!-- ============================== -->
        <!-- CREATE / EDIT MODAL PANEN      -->
        <!-- ============================== -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4"
                @click.self="closeModal"
            >
                <div class="w-full max-w-[500px] rounded-[22px] border border-[#E4E0D8] bg-white p-7 shadow-2xl">
                    <!-- Modal Header -->
                    <div class="mb-6 flex items-center justify-between">
                        <div>
                            <h3 class="text-[18px] font-extrabold tracking-[-0.3px] text-[#14282B]">
                                {{ modalMode === 'create' ? 'Catat Hasil Panen Baru' : 'Ubah Data Hasil Panen' }}
                            </h3>
                            <p class="mt-0.5 text-[11px] font-medium text-[#4A5F62]">
                                {{ modalMode === 'create' ? 'Input setoran tangkapan nelayan ke dalam basis data' : 'Perbarui rincian data panen yang dipilih' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-[#728284] transition hover:bg-[#F3F2EE]"
                            @click="closeModal"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <line x1="18" y1="6" x2="6" y2="18" />
                                <line x1="6" y1="6" x2="18" y2="18" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Form -->
                    <form @submit.prevent="submitForm" class="space-y-4">
                        <!-- Nelayan Selection -->
                        <div>
                            <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]">
                                Nelayan Penyetor <span class="text-[#C2410C]">*</span>
                            </label>
                            <select
                                v-model="form.user_id"
                                class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                :class="{ 'border-red-400 focus:border-red-400 focus:ring-red-400': form.errors.user_id }"
                            >
                                <option value="" disabled>-- Pilih Nelayan --</option>
                                <option v-for="nelayan in nelayanList" :key="nelayan.user_id" :value="nelayan.user_id">
                                    {{ nelayan.name }} ({{ nelayan.email }})
                                </option>
                            </select>
                            <p v-if="form.errors.user_id" class="mt-1 text-[10px] font-semibold text-red-600">
                                {{ form.errors.user_id }}
                            </p>
                        </div>

                        <!-- Spesies Ikan Selection -->
                        <div>
                            <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]">
                                Jenis Spesies Ikan <span class="text-[#C2410C]">*</span>
                            </label>
                            <select
                                v-model="form.species_id"
                                class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                :class="{ 'border-red-400 focus:border-red-400 focus:ring-red-400': form.errors.species_id }"
                            >
                                <option value="" disabled>-- Pilih Spesies Ikan --</option>
                                <option v-for="sp in speciesList" :key="sp.species_id" :value="sp.species_id">
                                    {{ sp.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.species_id" class="mt-1 text-[10px] font-semibold text-red-600">
                                {{ form.errors.species_id }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Berat (Kg) -->
                            <div>
                                <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]">
                                    Berat Tangkapan (Kg) <span class="text-[#C2410C]">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="form.weight_kg"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        placeholder="Contoh: 45.50"
                                        class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 pr-10 text-[12px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                        :class="{ 'border-red-400 focus:border-red-400 focus:ring-red-400': form.errors.weight_kg }"
                                    />
                                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-[11px] font-bold text-[#738587]">
                                        Kg
                                    </span>
                                </div>
                                <p v-if="form.errors.weight_kg" class="mt-1 text-[10px] font-semibold text-red-600">
                                    {{ form.errors.weight_kg }}
                                </p>
                            </div>

                            <!-- Tanggal Tangkap -->
                            <div>
                                <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]">
                                    Tanggal Tangkap <span class="text-[#C2410C]">*</span>
                                </label>
                                <input
                                    v-model="form.capture_date"
                                    type="date"
                                    :max="todayDate"
                                    class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                    :class="{ 'border-red-400 focus:border-red-400 focus:ring-red-400': form.errors.capture_date }"
                                />
                                <p v-if="form.errors.capture_date" class="mt-1 text-[10px] font-semibold text-red-600">
                                    {{ form.errors.capture_date }}
                                </p>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-3">
                            <button
                                type="button"
                                class="rounded-full border border-[#E4E0D8] bg-white px-5 py-2.5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-[#F3F2EE]"
                                @click="closeModal"
                            >
                                Batal
                            </button>
                            <button
                                id="btn-submit-panen"
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-full bg-[#C2410C] px-5 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-[#a3360a] disabled:opacity-50"
                                :disabled="form.processing"
                            >
                                <svg
                                    v-if="form.processing"
                                    class="h-3.5 w-3.5 animate-spin"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                </svg>
                                {{ modalMode === 'create' ? 'Simpan Data Panen' : 'Perbarui Data Panen' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>

        <!-- ============================== -->
        <!-- DELETE CONFIRMATION MODAL      -->
        <!-- ============================== -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showDeleteModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4"
                @click.self="closeDeleteModal"
            >
                <div class="w-full max-w-[420px] rounded-[22px] border border-[#E4E0D8] bg-white p-7 text-center shadow-2xl">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-red-50 text-[#C83223]">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>

                    <h3 class="text-[17px] font-extrabold text-[#14282B]">
                        Hapus Data Panen?
                    </h3>

                    <p class="mt-2 text-[11px] leading-[18px] text-[#4A5F62]">
                        Anda akan menghapus data setoran panen
                        <strong class="font-bold text-[#14282B]">{{ deletingRecord?.species_name }}</strong>
                        sebesar
                        <strong class="font-bold text-[#14282B]">{{ deletingRecord?.weight_formatted }}</strong>
                        oleh
                        <strong class="font-bold text-[#14282B]">{{ deletingRecord?.nelayan_name }}</strong>.
                        Tindakan ini tidak dapat dibatalkan.
                    </p>

                    <div class="mt-6 flex items-center justify-center gap-3">
                        <button
                            type="button"
                            class="rounded-full border border-[#E4E0D8] bg-white px-5 py-2.5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-[#F3F2EE]"
                            @click="closeDeleteModal"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full bg-[#C83223] px-5 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-[#a82819]"
                            @click="confirmDelete"
                        >
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </AdminLayout>
</template>
