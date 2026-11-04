<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref, computed, watch } from 'vue';

// ──────────────────────────────────────────────
// Props dari Controller
// ──────────────────────────────────────────────
const props = defineProps({
    catchRecords: Object,   // Paginated
    speciesList:  Array,    // [{species_id, name}]
    nelayanList:  Array,    // [{user_id, name}] — AC #1: hanya nelayan aktif
    filters:      Object,
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);

// ──────────────────────────────────────────────
// Filter & Search
// ──────────────────────────────────────────────
const search    = ref(props.filters?.search     ?? '');
const speciesId = ref(props.filters?.species_id ?? '');
const date      = ref(props.filters?.date       ?? '');

function applyFilters() {
    router.get(route('admin.data-panen.index'), {
        search:     search.value     || undefined,
        species_id: speciesId.value  || undefined,
        date:       date.value       || undefined,
    }, { preserveScroll: true, preserveState: true });
}

watch([search, speciesId, date], () => applyFilters());

// ──────────────────────────────────────────────
// Modal State
// ──────────────────────────────────────────────
const showModal   = ref(false);
const isEdit      = ref(false);
const showConfirm = ref(false);
const deleteTarget = ref(null);

// ──────────────────────────────────────────────
// Form (Tambah & Ubah)
// ──────────────────────────────────────────────
const form = useForm({
    catch_id:     null,
    species_id:   '',
    weight_kg:    '',
    capture_date: '',
    user_id:      '',   // AC #2: disimpan bersama data tangkapan
});

function openAdd() {
    isEdit.value = false;
    form.reset();
    form.clearErrors();
    showModal.value = true;
}

function openEdit(row) {
    isEdit.value = true;
    form.catch_id     = row.catch_id;
    form.species_id   = row.spesies_id;
    form.weight_kg    = row.berat;
    form.capture_date = row.capture_date;
    form.user_id      = row.nelayan_id;  // AC #1: isi dari akun Nelayan aktif
    form.clearErrors();
    showModal.value = true;
}

function submitForm() {
    if (isEdit.value) {
        form.put(route('admin.data-panen.update', form.catch_id), {
            preserveScroll: true,
            onSuccess: () => { showModal.value = false; form.reset(); },
        });
    } else {
        form.post(route('admin.data-panen.store'), {
            preserveScroll: true,
            onSuccess: () => { showModal.value = false; form.reset(); },
        });
    }
}

// ──────────────────────────────────────────────
// Hapus (Konfirmasi Modal)
// ──────────────────────────────────────────────
function confirmDelete(row) {
    deleteTarget.value = row;
    showConfirm.value  = true;
}

function doDelete() {
    router.delete(route('admin.data-panen.destroy', deleteTarget.value.catch_id), {
        preserveScroll: true,
        onSuccess: () => {
            showConfirm.value = false;
            deleteTarget.value = null;

            alert('Data panen berhasil dihapus!');
        },
    });
}

// ──────────────────────────────────────────────
// Helper
// ──────────────────────────────────────────────
function initials(name) {
    return (name || '')
        .split(' ')
        .slice(0, 2)
        .map(w => w[0] || '')
        .join('')
        .toUpperCase();
}

function paginateTo(url) {
    if (url) router.visit(url, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <Head title="Data Panen" />
    <AdminLayout>

        <!-- ─── Flash Notification ─────────────────────────── -->
        <div
            v-if="flashSuccess"
            class="mb-4 flex items-center gap-2.5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-[12px] font-semibold text-green-800"
        >
            <svg class="h-4 w-4 shrink-0 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            {{ flashSuccess }}
        </div>

        <!-- ─── Page Header ────────────────────────────────── -->
        <div class="mb-6 flex items-start justify-between">
            <div>
                <h1 class="text-[28px] font-extrabold tracking-[-0.7px] text-[#14282B]">Data Panen</h1>
                <p class="mt-1.5 text-[11px] text-[#4A5F62]">Kelola seluruh catatan hasil tangkapan nelayan.</p>
            </div>

            <!-- Tombol Tambah -->
            <button
                type="button"
                @click="openAdd"
                class="flex items-center gap-2 rounded-full bg-[#C2410C] px-5 py-3 text-[11px] font-extrabold text-white shadow-[0px_8px_18px_rgba(194,65,12,0.18)] transition hover:bg-[#a53609] active:scale-[0.98]"
            >
                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Data Panen
            </button>
        </div>

        <!-- ─── Section: Tabel + Filter ───────────────────── -->
        <div class="rounded-[19px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">

            <!-- Toolbar: Search + Dropdown Filter -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4E0D8] px-5 py-[17px]">

                <!-- Search -->
                <div class="flex h-[46px] w-full max-w-[320px] items-center gap-2.5 rounded-[12px] border border-[#E4E0D8] px-3.5 transition focus-within:border-[#C2410C] focus-within:ring-2 focus-within:ring-[#C2410C]/20">
                    <svg class="h-[18px] w-[18px] shrink-0 text-[#728284]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <circle cx="11" cy="11" r="8" /><path stroke-linecap="round" d="m21 21-4.35-4.35" />
                    </svg>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari spesies atau nelayan..."
                        class="w-full border-0 bg-transparent p-0 text-[10px] font-semibold text-[#14282B] placeholder-[#14282B]/40 outline-none focus:ring-0"
                    />
                </div>

                <!-- Dropdown Filters -->
                <div class="flex gap-2.5">
                    <!-- Filter Spesies -->
                    <div class="relative h-[48px] w-[155px] rounded-[12px] border border-[#E4E0D8] bg-white">
                        <span class="absolute left-3 top-[6px] text-[7px] font-extrabold uppercase tracking-wide text-[#899697]">Spesies</span>
                        <select
                            v-model="speciesId"
                            class="absolute inset-0 mt-[14px] w-full appearance-none border-0 bg-transparent px-3 pt-1 text-[9px] font-bold text-[#14282B] outline-none focus:ring-0"
                        >
                            <option value="">Semua Spesies</option>
                            <option v-for="s in speciesList" :key="s.species_id" :value="s.species_id">
                                {{ s.name }}
                            </option>
                        </select>
                        <svg class="pointer-events-none absolute right-3 top-1/2 h-2.5 w-2.5 -translate-y-1/2 text-[#14282B]" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M1 1l4 4 4-4" />
                        </svg>
                    </div>

                    <!-- Filter Tanggal -->
                    <div class="relative h-[48px] w-[155px] rounded-[12px] border border-[#E4E0D8] bg-white">
                        <span class="absolute left-3 top-[6px] text-[7px] font-extrabold uppercase tracking-wide text-[#899697]">Tanggal</span>
                        <input
                            v-model="date"
                            type="date"
                            class="absolute inset-0 mt-[14px] w-full border-0 bg-transparent px-3 pt-1 text-[9px] font-bold text-[#14282B] outline-none focus:ring-0"
                        />
                    </div>
                </div>
            </div>

            <!-- ─── Tabel Data ─────────────────────────────── -->
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-[#F3F2EE]">
                            <th class="px-4 py-[13px] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">No</th>
                            <th class="px-4 py-[13px] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">Spesies</th>
                            <th class="px-4 py-[13px] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">Berat (Kg)</th>
                            <th class="px-4 py-[13px] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">Tanggal Tangkap</th>
                            <th class="px-4 py-[13px] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">Nelayan Penginput</th>
                            <th class="px-4 py-[13px] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Empty state -->
                        <tr v-if="catchRecords.data.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-[12px] text-[#4A5F62]">
                                Belum ada data panen yang tercatat.
                            </td>
                        </tr>

                        <!-- Data rows -->
                        <tr
                            v-for="(row, i) in catchRecords.data"
                            :key="row.catch_id"
                            class="border-t border-[#E4E0D8] transition hover:bg-[#F6F4F0]/60"
                        >
                            <!-- No -->
                            <td class="px-4 py-[15px] text-[10px] font-semibold text-[#4A5F62]">
                                {{ String((catchRecords.current_page - 1) * catchRecords.per_page + i + 1).padStart(2, '0') }}
                            </td>

                            <!-- Spesies -->
                            <td class="px-4 py-[15px]">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-[#E4EDED]">
                                        <span class="text-[8px] font-extrabold text-[#0F2F33]">
                                            {{ initials(row.spesies) }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] font-extrabold text-[#14282B]">{{ row.spesies }}</span>
                                </div>
                            </td>

                            <!-- Berat -->
                            <td class="px-4 py-[15px] text-[10px] font-extrabold text-[#14282B]">
                                {{ row.berat }} Kg
                            </td>

                            <!-- Tanggal -->
                            <td class="px-4 py-[15px] text-[10px] font-semibold text-[#4A5F62]">
                                {{ row.tanggal }}
                            </td>

                            <!-- Nelayan Penginput (AC #1 & #2) -->
                            <td class="px-4 py-[15px]">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#F1E5D8]">
                                        <span class="text-[8px] font-extrabold text-[#80522D]">
                                            {{ initials(row.nelayan) }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] font-semibold text-[#4A5F62]">{{ row.nelayan }}</span>
                                </div>
                            </td>

                            <!-- Aksi -->
                            <td class="px-4 py-[15px]">
                                <div class="flex items-center gap-1.5">
                                    <!-- Ubah -->
                                    <button
                                        type="button"
                                        @click="openEdit(row)"
                                        class="flex h-[38px] w-[38px] items-center justify-center rounded-[11px] border border-[#E4E0D8] text-[#4A5F62] transition hover:border-[#C2410C] hover:bg-[#FFF5F0] hover:text-[#C2410C]"
                                        :title="'Ubah ' + row.spesies"
                                    >
                                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828a2 2 0 01-1.414.586H9v-2a2 2 0 01.586-1.414z" />
                                        </svg>
                                    </button>

                                    <!-- Hapus -->
                                    <button
                                        type="button"
                                        @click="confirmDelete(row)"
                                        class="flex h-[38px] w-[38px] items-center justify-center rounded-[11px] border border-[#E4E0D8] text-[#4A5F62] transition hover:border-red-500 hover:bg-red-50 hover:text-red-600"
                                        :title="'Hapus ' + row.spesies"
                                    >
                                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3M3 7h18" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- ─── Pagination ──────────────────────────────── -->
            <div class="flex items-center justify-between border-t border-[#E4E0D8] px-5 py-4">
                <span class="text-[9px] text-[#4A5F62]">
                    Menampilkan {{ catchRecords.from ?? 0 }}–{{ catchRecords.to ?? 0 }} dari {{ catchRecords.total }} data
                </span>

                <div class="flex items-center gap-1.5">
                    <!-- Prev -->
                    <button
                        @click="paginateTo(catchRecords.prev_page_url)"
                        :disabled="!catchRecords.prev_page_url"
                        class="flex h-9 w-9 items-center justify-center rounded-[9px] border border-[#E4E0D8] transition disabled:opacity-30 enabled:hover:border-[#C2410C] enabled:hover:text-[#C2410C]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <!-- Page Numbers -->
                    <template v-for="link in catchRecords.links.slice(1, -1)" :key="link.label">
                        <button
                            @click="paginateTo(link.url)"
                            :disabled="!link.url"
                            class="flex h-9 w-9 items-center justify-center rounded-[9px] border text-[9px] font-extrabold transition"
                            :class="link.active
                                ? 'border-[#C2410C] bg-[#C2410C] text-white'
                                : 'border-[#E4E0D8] text-[#4A5F62] hover:border-[#C2410C] hover:text-[#C2410C]'"
                        >
                            {{ link.label }}
                        </button>
                    </template>

                    <!-- Next -->
                    <button
                        @click="paginateTo(catchRecords.next_page_url)"
                        :disabled="!catchRecords.next_page_url"
                        class="flex h-9 w-9 items-center justify-center rounded-[9px] border border-[#E4E0D8] transition disabled:opacity-30 enabled:hover:border-[#C2410C] enabled:hover:text-[#C2410C]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

    </AdminLayout>

    <!-- ════════════════════════════════════════════════════
         MODAL: Tambah / Ubah Data Panen (US-02)
    ════════════════════════════════════════════════════ -->
    <div
        v-if="showModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm"
        @click.self="showModal = false"
    >
        <div class="w-full max-w-lg rounded-[20px] border border-[#E4E0D8] bg-white p-7 shadow-2xl">

            <!-- Header Modal -->
            <div class="mb-5 flex items-center justify-between border-b border-[#E4E0D8] pb-4">
                <h2 class="text-[18px] font-extrabold tracking-[-0.5px] text-[#14282B]">
                    {{ isEdit ? 'Ubah Data Panen' : 'Tambah Data Panen' }}
                </h2>
                <button @click="showModal = false" class="rounded-lg p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Form -->
            <form @submit.prevent="submitForm" class="space-y-4">

                <!-- Spesies -->
                <div>
                    <label class="mb-1.5 block text-[12px] font-extrabold text-[#14282B]">Spesies Ikan</label>
                    <select
                        v-model="form.species_id"
                        class="w-full rounded-[12px] border px-3.5 py-3 text-[13px] font-medium text-[#14282B] transition focus:border-[#C2410C] focus:ring-2 focus:ring-[#C2410C]/20"
                        :class="form.errors.species_id ? 'border-red-500' : 'border-[#E4E0D8]'"
                    >
                        <option value="" disabled>-- Pilih Spesies --</option>
                        <option v-for="s in speciesList" :key="s.species_id" :value="s.species_id">{{ s.name }}</option>
                    </select>
                    <p v-if="form.errors.species_id" class="mt-1 text-[11px] text-red-600">{{ form.errors.species_id }}</p>
                </div>

                <!-- Berat -->
                <div>
                    <label class="mb-1.5 block text-[12px] font-extrabold text-[#14282B]">Berat Tangkapan (Kg)</label>
                    <div
                        class="flex items-center rounded-[12px] border px-3.5 transition focus-within:border-[#C2410C] focus-within:ring-2 focus-within:ring-[#C2410C]/20"
                        :class="form.errors.weight_kg ? 'border-red-500' : 'border-[#E4E0D8]'"
                    >
                        <input
                            v-model="form.weight_kg"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="Contoh: 96"
                            class="w-full border-0 bg-transparent py-3 text-[13px] font-medium text-[#14282B] placeholder-[#93A0A1] outline-none focus:ring-0"
                        />
                        <span class="shrink-0 text-[12px] font-semibold text-[#4A5F62]">Kg</span>
                    </div>
                    <p v-if="form.errors.weight_kg" class="mt-1 text-[11px] text-red-600">{{ form.errors.weight_kg }}</p>
                </div>

                <!-- Tanggal Tangkap -->
                <div>
                    <label class="mb-1.5 block text-[12px] font-extrabold text-[#14282B]">Tanggal Tangkap</label>
                    <input
                        v-model="form.capture_date"
                        type="date"
                        :max="new Date().toISOString().split('T')[0]"
                        class="w-full rounded-[12px] border px-3.5 py-3 text-[13px] font-medium text-[#14282B] transition focus:border-[#C2410C] focus:ring-2 focus:ring-[#C2410C]/20"
                        :class="form.errors.capture_date ? 'border-red-500' : 'border-[#E4E0D8]'"
                    />
                    <p v-if="form.errors.capture_date" class="mt-1 text-[11px] text-red-600">{{ form.errors.capture_date }}</p>
                </div>

                <!-- ─── Nelayan Penginput — US-02 (AC #1, #2, #3) ─── -->
                <div>
                    <label class="mb-1.5 block text-[12px] font-extrabold text-[#14282B]">
                        Nelayan Penginput
                        <span class="ml-1 text-[10px] font-semibold text-red-500">* Wajib</span>
                    </label>

                    <!-- AC #1: daftar hanya Nelayan aktif -->
                    <select
                        v-model="form.user_id"
                        class="w-full rounded-[12px] border px-3.5 py-3 text-[13px] font-medium text-[#14282B] transition focus:border-[#C2410C] focus:ring-2 focus:ring-[#C2410C]/20"
                        :class="form.errors.user_id ? 'border-red-500 ring-2 ring-red-100' : 'border-[#E4E0D8]'"
                    >
                        <option value="" disabled>-- Pilih Nelayan --</option>
                        <!-- AC #1: hanya akun Nelayan aktif -->
                        <option v-for="n in nelayanList" :key="n.user_id" :value="n.user_id">
                            {{ n.name }}
                        </option>
                    </select>

                    <!-- Preview avatar nelayan yang dipilih -->
                    <div
                        v-if="form.user_id"
                        class="mt-2 flex items-center gap-2 rounded-xl border border-[#E4EDED] bg-[#F6F4F0] px-3 py-2"
                    >
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#F1E5D8]">
                            <span class="text-[9px] font-extrabold text-[#80522D]">
                                {{ initials(nelayanList.find(n => n.user_id === form.user_id)?.name ?? '') }}
                            </span>
                        </div>
                        <span class="text-[11px] font-semibold text-[#4A5F62]">
                            {{ nelayanList.find(n => n.user_id === form.user_id)?.name }}
                        </span>
                        <span class="ml-auto rounded-full bg-green-100 px-2 py-0.5 text-[9px] font-bold text-green-700">
                            Aktif
                        </span>
                    </div>

                    <!-- AC #3: Pesan error wajib pilih nelayan -->
                    <p v-if="form.errors.user_id" class="mt-1 text-[11px] text-red-600">
                        {{ form.errors.user_id }}
                    </p>
                    <p v-else class="mt-1 text-[10px] text-[#809092]">
                        Hanya menampilkan akun Nelayan yang berstatus aktif.
                    </p>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        @click="showModal = false"
                        class="rounded-full border border-[#E4E0D8] px-5 py-2.5 text-[12px] font-bold text-[#4A5F62] transition hover:bg-gray-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex items-center gap-2 rounded-full bg-[#C2410C] px-6 py-2.5 text-[12px] font-extrabold text-white shadow-[0px_8px_18px_rgba(194,65,12,0.18)] transition hover:bg-[#a53609] disabled:opacity-50"
                    >
                        <svg v-if="form.processing" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                        {{ isEdit ? 'Simpan Perubahan' : 'Tambah Data' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════
         MODAL: Konfirmasi Hapus
    ════════════════════════════════════════════════════ -->
    <div
        v-if="showConfirm"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm"
        @click.self="showConfirm = false"
    >
        <div class="w-full max-w-sm rounded-[20px] border border-[#E4E0D8] bg-white p-6 shadow-2xl">
            <div class="mb-4 flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-50 text-red-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-[15px] font-extrabold text-[#14282B]">Hapus Data Panen?</h3>
                    <p class="text-[11px] text-[#4A5F62]">
                        Anda akan menghapus <span class="font-bold text-[#14282B]">{{ deleteTarget?.spesies }}</span>. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button @click="showConfirm = false" class="rounded-full border border-[#E4E0D8] px-5 py-2 text-[12px] font-bold text-[#4A5F62] transition hover:bg-gray-50">
                    Batal
                </button>
                <button @click="doDelete" class="rounded-full bg-red-600 px-5 py-2 text-[12px] font-extrabold text-white transition hover:bg-red-700">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</template>

