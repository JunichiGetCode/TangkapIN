<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    species: {
        type: Array,
        default: () => [],
    },
    totalCount: {
        type: Number,
        default: 0,
    },
    filters: {
        type: Object,
        default: () => ({ search: '' }),
    },
});

const page = usePage();

// Flash messages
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

// Search
const searchQuery = ref(props.filters.search || '');
let searchTimeout = null;
function onSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            route('admin.master-data.spesies'),
            { search: searchQuery.value || undefined },
            { preserveState: true, preserveScroll: true }
        );
    }, 350);
}

// Modal state
const showModal = ref(false);
const modalMode = ref('create'); // 'create' | 'edit'
const editingSpecies = ref(null);

const todayDate = new Date().toISOString().split('T')[0];

const form = useForm({
    name: '',
    weight_kg: '',
    capture_date: todayDate,
    description: '',
});

function openCreateModal() {
    modalMode.value = 'create';
    editingSpecies.value = null;
    form.reset();
    form.clearErrors();
    form.name = '';
    form.weight_kg = '';
    form.capture_date = todayDate;
    form.description = '';
    showModal.value = true;
}

function openEditModal(species) {
    modalMode.value = 'edit';
    editingSpecies.value = species;
    form.name = species.name;
    form.weight_kg = species.weight_kg !== null && species.weight_kg !== undefined ? species.weight_kg : '';
    form.capture_date = species.capture_date || todayDate;
    form.description = species.description || '';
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
        form.post(route('admin.master-data.spesies.store'), {
            onSuccess: () => closeModal(),
            preserveScroll: true,
        });
    } else {
        form.put(route('admin.master-data.spesies.update', editingSpecies.value.species_id), {
            onSuccess: () => closeModal(),
            preserveScroll: true,
        });
    }
}

// Delete confirmation
const showDeleteModal = ref(false);
const deletingSpecies = ref(null);

function openDeleteModal(species) {
    deletingSpecies.value = species;
    showDeleteModal.value = true;
}

function closeDeleteModal() {
    showDeleteModal.value = false;
    deletingSpecies.value = null;
}

function confirmDelete() {
    router.delete(route('admin.master-data.spesies.destroy', deletingSpecies.value.species_id), {
        onSuccess: () => closeDeleteModal(),
        preserveScroll: true,
    });
}

// Helper: get initials from species name
function getInitials(name) {
    if (!name) return 'SP';
    return name
        .split(' ')
        .map((w) => w[0])
        .join('')
        .substring(0, 2)
        .toUpperCase();
}
</script>

<template>
    <Head title="Master Data Spesies Ikan" />

    <AdminLayout activeMenu="master">
        <template #header-title>
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-1.5 text-[11px] font-bold leading-4">
                <span class="text-[#4A5F62]">Admin</span>
                <span class="text-[#A7AFAE]">/</span>
                <span class="text-[#4A5F62]">Master Data</span>
                <span class="text-[#A7AFAE]">/</span>
                <span class="text-[#14282B]">Spesies Ikan</span>
            </nav>
        </template>

        <!-- Flash notification -->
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
                class="mb-5 flex items-center gap-3 rounded-2xl border px-5 py-3.5 text-[12px] font-bold shadow-sm"
                :class="
                    flashSuccess
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        : 'border-red-200 bg-red-50 text-red-800'
                "
            >
                <!-- Success Icon -->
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
                <!-- Error Icon -->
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

        <!-- Page Title Row -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[28px] font-extrabold leading-[34px] tracking-[-0.7px] text-[#14282B]">
                    Master Data Spesies Ikan
                </h1>
                <p class="mt-1.5 text-[11px] font-normal leading-4 text-[#4A5F62]">
                    Kelola data spesies ikan, berat hasil tangkapan, dan tanggal penangkapan
                </p>
            </div>

            <!-- Tambah Spesies Button -->
            <button
                id="btn-tambah-spesies"
                type="button"
                class="inline-flex items-center gap-2 rounded-full bg-[#C2410C] px-5 py-3 text-[11px] font-extrabold text-white shadow-sm transition-all duration-200 hover:bg-[#a3360a] hover:shadow-md active:scale-[0.97]"
                @click="openCreateModal"
            >
                <svg
                    class="h-[18px] w-[18px]"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    viewBox="0 0 24 24"
                >
                    <line x1="12" y1="5" x2="12" y2="19" />
                    <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                <span>Tambah Spesies</span>
            </button>
        </div>

        <!-- Main Table Card -->
        <section
            class="overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
        >
            <!-- Card Header -->
            <div class="flex items-center justify-between px-[21px] py-4" style="min-height: 80px">
                <div>
                    <h2 class="text-[13px] font-bold leading-[18px] text-[#14282B]">Daftar Spesies & Tangkapan</h2>
                    <p class="text-[10px] font-normal leading-[14px] text-[#4A5F62]">
                        {{ totalCount }} spesies terdaftar di sistem
                    </p>
                </div>

                <!-- Search Input -->
                <div
                    class="flex items-center gap-[9px] rounded-xl border border-[#E4E0D8] px-[14px] transition-colors focus-within:border-[#0F2F33]"
                    style="width: 315px; height: 46px"
                >
                    <svg
                        class="h-[18px] w-[18px] shrink-0 text-[#728284]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        viewBox="0 0 24 24"
                    >
                        <circle cx="11" cy="11" r="7" />
                        <line x1="21" y1="21" x2="16.65" y2="16.65" />
                    </svg>
                    <input
                        id="search-spesies"
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama spesies..."
                        class="h-full w-full border-0 bg-transparent text-[11px] font-semibold leading-[13px] text-[#14282B] placeholder:text-[#14282B]/50 focus:outline-none focus:ring-0"
                        @input="onSearch"
                    />
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-[#F3F2EE]">
                            <th
                                class="w-[60px] px-[18px] py-[15px] text-[9px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]"
                            >
                                No
                            </th>
                            <th
                                class="w-[230px] px-[18px] py-[15px] text-[9px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]"
                            >
                                Nama Spesies
                            </th>
                            <th
                                class="w-[140px] px-[18px] py-[15px] text-[9px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]"
                            >
                                Berat Ikan
                            </th>
                            <th
                                class="w-[160px] px-[18px] py-[15px] text-[9px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]"
                            >
                                Tanggal Tangkapan
                            </th>
                            <th
                                class="px-[18px] py-[15px] text-[9px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]"
                            >
                                Deskripsi
                            </th>
                            <th
                                class="w-[100px] px-[18px] py-[15px] text-[9px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]"
                            >
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in species"
                            :key="item.species_id"
                            class="border-t border-[#E4E0D8] transition-colors duration-150 hover:bg-[#F6F4F0]/60"
                        >
                            <!-- No -->
                            <td class="px-[18px] py-4 text-[10px] font-semibold leading-[15px] text-[#4A5F62]">
                                {{ String(item.index).padStart(2, '0') }}
                            </td>

                            <!-- Nama Spesies -->
                            <td class="px-[18px] py-4">
                                <div class="flex items-center gap-[10px]">
                                    <div
                                        class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-[10px] bg-[#E4EDED] text-[8px] font-extrabold leading-3 text-[#0F2F33]"
                                    >
                                        {{ getInitials(item.name) }}
                                    </div>
                                    <span
                                        class="text-[11px] font-extrabold leading-[15px] text-[#14282B]"
                                    >
                                        {{ item.name }}
                                    </span>
                                </div>
                            </td>

                            <!-- Berat Ikan (Kg) -->
                            <td class="px-[18px] py-4">
                                <span
                                    v-if="item.weight_formatted && item.weight_formatted !== '-'"
                                    class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#14282B]"
                                >
                                    {{ item.weight_formatted }}
                                </span>
                                <span v-else class="text-[11px] font-semibold text-[#A7AFAE]">-</span>
                            </td>

                            <!-- Tanggal Tangkapan -->
                            <td class="px-[18px] py-4">
                                <span
                                    v-if="item.capture_date_formatted && item.capture_date_formatted !== '-'"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#E4EDED]/70 px-2.5 py-1 text-[10px] font-bold text-[#0F2F33]"
                                >
                                    <svg class="h-3 w-3 text-[#0F2F33]/70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                        <line x1="16" y1="2" x2="16" y2="6" />
                                        <line x1="8" y1="2" x2="8" y2="6" />
                                        <line x1="3" y1="10" x2="21" y2="10" />
                                    </svg>
                                    {{ item.capture_date_formatted }}
                                </span>
                                <span v-else class="text-[11px] font-semibold text-[#A7AFAE]">-</span>
                            </td>

                            <!-- Deskripsi -->
                            <td
                                class="max-w-[320px] truncate px-[18px] py-4 text-[10px] font-semibold leading-4 text-[#4A5F62]"
                            >
                                {{ item.description || '-' }}
                            </td>

                            <!-- Aksi -->
                            <td class="px-[18px] py-4">
                                <div class="flex items-center gap-[3px]">
                                    <!-- Edit Button -->
                                    <button
                                        :id="'btn-edit-' + item.species_id"
                                        type="button"
                                        :title="'Ubah ' + item.name"
                                        class="flex h-[36px] w-[36px] items-center justify-center rounded-[11px] transition-colors duration-150 hover:bg-[#E4EDED]"
                                        @click="openEditModal(item)"
                                    >
                                        <svg
                                            class="h-[17px] w-[17px] text-[#4A5F62]"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"
                                            />
                                            <path
                                                d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"
                                            />
                                        </svg>
                                    </button>

                                    <!-- Delete Button -->
                                    <button
                                        :id="'btn-delete-' + item.species_id"
                                        type="button"
                                        :title="'Hapus ' + item.name"
                                        class="flex h-[36px] w-[36px] items-center justify-center rounded-[11px] transition-colors duration-150 hover:bg-red-50 hover:text-red-600"
                                        @click="openDeleteModal(item)"
                                    >
                                        <svg
                                            class="h-[17px] w-[17px] text-[#4A5F62]"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            viewBox="0 0 24 24"
                                        >
                                            <polyline points="3 6 5 6 21 6" />
                                            <path
                                                d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty state -->
                        <tr v-if="species.length === 0">
                            <td
                                colspan="6"
                                class="px-6 py-16 text-center"
                            >
                                <div class="flex flex-col items-center gap-3">
                                    <div
                                        class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#E4EDED]"
                                    >
                                        <svg
                                            class="h-7 w-7 text-[#728284]"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"
                                            />
                                        </svg>
                                    </div>
                                    <p class="text-[12px] font-semibold text-[#738587]">
                                        {{ filters.search ? 'Tidak ditemukan spesies dengan kata kunci tersebut.' : 'Belum ada data spesies.' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer -->
            <div
                class="flex items-center border-t border-[#E4E0D8] px-[21px]"
                style="min-height: 59px"
            >
                <span class="text-[10px] font-normal leading-[14px] text-[#4A5F62]">
                    Menampilkan {{ species.length }} dari {{ totalCount }} spesies
                </span>
            </div>
        </section>

        <!-- ============================================== -->
        <!-- CREATE / EDIT MODAL: SPESIES, BERAT, TANGGAL   -->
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
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4"
                @click.self="closeModal"
            >
                <Transition
                    enter-active-class="transition duration-250 ease-out"
                    enter-from-class="scale-95 opacity-0"
                    enter-to-class="scale-100 opacity-100"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="scale-100 opacity-100"
                    leave-to-class="scale-95 opacity-0"
                    appear
                >
                    <div
                        class="w-full max-w-[480px] rounded-[22px] border border-[#E4E0D8] bg-white p-7 shadow-2xl"
                    >
                        <!-- Modal Header -->
                        <div class="mb-5 flex items-center justify-between">
                            <div>
                                <h3
                                    class="text-[18px] font-extrabold tracking-[-0.3px] text-[#14282B]"
                                >
                                    {{ modalMode === 'create' ? 'Tambah Spesies Baru' : 'Ubah Data Spesies' }}
                                </h3>
                                <p class="mt-0.5 text-[11px] font-medium text-[#4A5F62]">
                                    {{
                                        modalMode === 'create'
                                            ? 'Masukkan nama spesies, berat ikan, dan tanggal penangkapan.'
                                            : 'Perbarui nama spesies, berat ikan, dan tanggal penangkapan.'
                                    }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-[#728284] transition hover:bg-[#F3F2EE]"
                                @click="closeModal"
                            >
                                <svg
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    viewBox="0 0 24 24"
                                >
                                    <line x1="18" y1="6" x2="6" y2="18" />
                                    <line x1="6" y1="6" x2="18" y2="18" />
                                </svg>
                            </button>
                        </div>

                        <!-- Form -->
                        <form @submit.prevent="submitForm" class="space-y-4">
                            <!-- Input Nama Spesies Manual (Direct Input, No Select) -->
                            <div>
                                <label
                                    for="modal-name"
                                    class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]"
                                >
                                    Nama Spesies <span class="text-[#C2410C]">*</span>
                                </label>
                                <input
                                    id="modal-name"
                                    v-model="form.name"
                                    type="text"
                                    placeholder="Contoh: Ikan Kakap Merah"
                                    class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] placeholder:text-[#14282B]/40 transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                    :class="{ 'border-red-400': form.errors.name }"
                                />
                                <p
                                    v-if="form.errors.name"
                                    class="mt-1 text-[10px] font-semibold text-red-600"
                                >
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <!-- Grid 2 Kolom: Berat Ikan & Tanggal Tangkapan -->
                            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                <!-- Berat Ikan (Kg) -->
                                <div>
                                    <label
                                        for="modal-weight"
                                        class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]"
                                    >
                                        Berat Ikan (Kg) <span class="text-[#C2410C]">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            id="modal-weight"
                                            v-model="form.weight_kg"
                                            type="number"
                                            step="0.1"
                                            min="0.1"
                                            placeholder="Contoh: 45.5"
                                            class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 pr-10 text-[12px] font-semibold text-[#14282B] placeholder:text-[#14282B]/40 transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                            :class="{ 'border-red-400': form.errors.weight_kg }"
                                        />
                                        <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-[11px] font-bold text-[#738587]">
                                            Kg
                                        </span>
                                    </div>
                                    <p
                                        v-if="form.errors.weight_kg"
                                        class="mt-1 text-[10px] font-semibold text-red-600"
                                    >
                                        {{ form.errors.weight_kg }}
                                    </p>
                                </div>

                                <!-- Tanggal Tangkapan -->
                                <div>
                                    <label
                                        for="modal-date"
                                        class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]"
                                    >
                                        Tanggal Tangkapan <span class="text-[#C2410C]">*</span>
                                    </label>
                                    <input
                                        id="modal-date"
                                        v-model="form.capture_date"
                                        type="date"
                                        :max="todayDate"
                                        class="w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                        :class="{ 'border-red-400': form.errors.capture_date }"
                                    />
                                    <p
                                        v-if="form.errors.capture_date"
                                        class="mt-1 text-[10px] font-semibold text-red-600"
                                    >
                                        {{ form.errors.capture_date }}
                                    </p>
                                </div>
                            </div>

                            <!-- Description Field -->
                            <div>
                                <label
                                    for="modal-description"
                                    class="mb-1.5 block text-[10px] font-bold uppercase tracking-[0.3px] text-[#4A5F62]"
                                >
                                    Deskripsi (Opsional)
                                </label>
                                <textarea
                                    id="modal-description"
                                    v-model="form.description"
                                    rows="2"
                                    placeholder="Deskripsi singkat tentang spesies atau catatan hasil tangkapan..."
                                    class="w-full resize-none rounded-xl border border-[#E4E0D8] bg-white px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] placeholder:text-[#14282B]/40 transition focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                                    :class="{ 'border-red-400': form.errors.description }"
                                ></textarea>
                                <p
                                    v-if="form.errors.description"
                                    class="mt-1 text-[10px] font-semibold text-red-600"
                                >
                                    {{ form.errors.description }}
                                </p>
                            </div>

                            <!-- Buttons: Batal & Simpan -->
                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button
                                    type="button"
                                    class="rounded-full border border-[#E4E0D8] bg-white px-5 py-2.5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-[#F3F2EE]"
                                    @click="closeModal"
                                >
                                    Batal
                                </button>
                                <button
                                    id="btn-submit-spesies"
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
                                        <circle
                                            class="opacity-25"
                                            cx="12"
                                            cy="12"
                                            r="10"
                                            stroke="currentColor"
                                            stroke-width="4"
                                        />
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                                        />
                                    </svg>
                                    {{ modalMode === 'create' ? 'Simpan' : 'Perbarui' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </Transition>
            </div>
        </Transition>

        <!-- ======================== -->
        <!-- DELETE CONFIRM MODAL     -->
        <!-- ======================== -->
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
                <Transition
                    enter-active-class="transition duration-250 ease-out"
                    enter-from-class="scale-95 opacity-0"
                    enter-to-class="scale-100 opacity-100"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="scale-100 opacity-100"
                    leave-to-class="scale-95 opacity-0"
                    appear
                >
                    <div
                        class="w-full max-w-[400px] rounded-[22px] border border-[#E4E0D8] bg-white p-7 shadow-2xl"
                    >
                        <!-- Icon -->
                        <div
                            class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-red-50"
                        >
                            <svg
                                class="h-7 w-7 text-[#C83223]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"
                                />
                            </svg>
                        </div>

                        <h3
                            class="text-center text-[16px] font-extrabold tracking-[-0.2px] text-[#14282B]"
                        >
                            Hapus Spesies?
                        </h3>
                        <p
                            class="mt-1.5 text-center text-[11px] font-normal leading-[17px] text-[#4A5F62]"
                        >
                            Anda yakin ingin menghapus
                            <strong class="font-bold text-[#14282B]">{{ deletingSpecies?.name }}</strong>?
                            Tindakan ini tidak dapat dibatalkan.
                        </p>

                        <!-- Buttons -->
                        <div class="mt-6 flex items-center justify-center gap-3">
                            <button
                                type="button"
                                class="rounded-full border border-[#E4E0D8] bg-white px-5 py-2.5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-[#F3F2EE]"
                                @click="closeDeleteModal"
                            >
                                Batal
                            </button>
                            <button
                                id="btn-confirm-delete"
                                type="button"
                                class="inline-flex items-center gap-2 rounded-full bg-[#C83223] px-5 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-[#a82819]"
                                @click="confirmDelete"
                            >
                                <svg
                                    class="h-3.5 w-3.5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    viewBox="0 0 24 24"
                                >
                                    <polyline points="3 6 5 6 21 6" />
                                    <path
                                        d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"
                                    />
                                </svg>
                                Ya, Hapus
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </AdminLayout>
</template>
