<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    users: {
        type: Array,
        default: () => [],
    },
    counts: {
        type: Object,
        default: () => ({
            all: 0,
            nelayan: 0,
            customer: 0,
            active: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            role: 'all',
            search: '',
        }),
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

// State filter tab aktif ('all', 'nelayan', 'customer')
const currentTab = ref(props.filters.role || 'all');
const searchQuery = ref(props.filters.search || '');

// Ganti tab filter
const switchTab = (tab) => {
    currentTab.value = tab;
    applyFilter();
};

const applyFilter = () => {
    router.get(
        route('admin.pengguna.index'),
        {
            role: currentTab.value,
            search: searchQuery.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

// Modal Tambah Akun (US-20)
const isCreateModalOpen = ref(false);
const showPassword = ref(false);
const showConfirmPassword = ref(false);

const form = useForm({
    name: '',
    email: '',
    role: 'nelayan', // default peran Nelayan
    password: '',
    password_confirmation: '',
});

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.role = 'nelayan';
    showPassword.value = false;
    showConfirmPassword.value = false;
    isCreateModalOpen.value = true;
};

const closeCreateModal = () => {
    isCreateModalOpen.value = false;
    form.reset();
    form.clearErrors();
};

const submitCreateUser = () => {
    form.post(route('admin.pengguna.store'), {
        preserveScroll: true,
        onSuccess: () => {
            closeCreateModal();
        },
    });
};

// Modal Konfirmasi Ubah Status (Blokir / Aktifkan)
const isConfirmStatusModalOpen = ref(false);
const selectedUserForStatus = ref(null);
const isUpdatingStatus = ref(false);

const openStatusModal = (user) => {
    selectedUserForStatus.value = user;
    isConfirmStatusModalOpen.value = true;
};

const closeStatusModal = () => {
    isConfirmStatusModalOpen.value = false;
    selectedUserForStatus.value = null;
};

const confirmToggleStatus = () => {
    if (!selectedUserForStatus.value) return;

    isUpdatingStatus.value = true;
    router.patch(
        route('admin.pengguna.toggle-status', selectedUserForStatus.value.user_id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isUpdatingStatus.value = false;
                closeStatusModal();
            },
        }
    );
};
</script>

<template>
    <Head title="Manajemen Pengguna TangkapIN" />

    <AdminLayout activeMenu="pengguna">
        <!-- ─── Flash Notification ─────────────────────────── -->
        <transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="transform -translate-y-2 opacity-0"
            enter-to-class="transform translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="transform translate-y-0 opacity-100"
            leave-to-class="transform -translate-y-2 opacity-0"
        >
            <div
                v-if="flashSuccess"
                class="mb-6 flex items-center justify-between rounded-xl border border-[#8FC19C]/60 bg-[#D3F0DC]/80 px-5 py-3.5 text-[11px] font-bold text-[#14532D] shadow-sm backdrop-blur"
            >
                <div class="flex items-center gap-2.5">
                    <svg class="h-4 w-4 shrink-0 text-[#14532D]" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ flashSuccess }}</span>
                </div>
                <button
                    type="button"
                    @click="page.props.flash.success = null"
                    class="rounded p-1 text-[#14532D]/70 transition hover:bg-[#14532D]/10 hover:text-[#14532D]"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>
        </transition>

        <transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="transform -translate-y-2 opacity-0"
            enter-to-class="transform translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="transform translate-y-0 opacity-100"
            leave-to-class="transform -translate-y-2 opacity-0"
        >
            <div
                v-if="flashError"
                class="mb-6 flex items-center justify-between rounded-xl border border-[#E5AAA2] bg-[#F8D7D3]/80 px-5 py-3.5 text-[11px] font-bold text-[#7A1F14] shadow-sm backdrop-blur"
            >
                <div class="flex items-center gap-2.5">
                    <svg class="h-4 w-4 shrink-0 text-[#7A1F14]" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ flashError }}</span>
                </div>
                <button
                    type="button"
                    @click="page.props.flash.error = null"
                    class="rounded p-1 text-[#7A1F14]/70 transition hover:bg-[#7A1F14]/10 hover:text-[#7A1F14]"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>
        </transition>

        <!-- ─── Header Slot: Breadcrumb & Nav Info ───────────── -->
        <template #header-title>
            <div class="flex items-center gap-2 text-[11px] font-bold text-[#4A5F62]">
                <span>Admin</span>
                <span class="text-[#A7AFAE]">/</span>
                <span class="text-[#14282B]">Manajemen Pengguna</span>
            </div>
        </template>

        <!-- ─── Main Content Wrapper ────────────────────────── -->
        <div class="mx-auto max-w-[1500px]">
            <!-- Top Section: Title & Action Button -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-[28px] font-extrabold tracking-[-0.7px] text-[#14282B]">
                        Manajemen Pengguna
                    </h1>
                    <p class="mt-1 text-[11px] font-normal text-[#4A5F62]">
                        Kelola akses akun nelayan dan customer TangkapIN.
                    </p>
                </div>

                <!-- US-20: Tombol Tambah Akun -->
                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex h-[46px] items-center justify-center gap-2 rounded-full bg-[#C2410C] px-5 text-[10px] font-extrabold text-white shadow-sm transition hover:bg-[#a83709] focus:outline-none focus:ring-2 focus:ring-[#C2410C] focus:ring-offset-2 active:scale-95"
                >
                    <svg
                        class="h-[18px] w-[18px]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <line x1="12" y1="5" x2="12" y2="19" />
                        <line x1="5" y1="12" x2="19" y2="12" />
                    </svg>
                    <span>Tambah Akun</span>
                </button>
            </div>

            <!-- ─── Section Card Pengguna (Mockup) ───────────── -->
            <section
                class="mt-6 overflow-hidden rounded-[19px] border border-[#E4E0D8] bg-white shadow-[0px_3px_12px_rgba(38,57,59,0.03)]"
            >
                <!-- 1. Tab List Bar -->
                <div class="flex items-end border-b border-[#E4E0D8] px-6 gap-7">
                    <!-- Tab Semua -->
                    <button
                        type="button"
                        @click="switchTab('all')"
                        class="relative flex h-[68px] items-center gap-2 pb-1 text-[11px] font-extrabold transition focus:outline-none"
                        :class="currentTab === 'all' ? 'text-[#C2410C]' : 'text-[#4A5F62] hover:text-[#14282B]'"
                    >
                        <span>Semua</span>
                        <span
                            class="inline-flex h-5 min-w-[22px] items-center justify-center rounded-full px-1.5 text-[8px] font-extrabold"
                            :class="currentTab === 'all' ? 'bg-[#FAE6DD] text-[#C2410C]' : 'bg-[#F3F2EE] text-[#4A5F62]'"
                        >
                            {{ counts.all }}
                        </span>
                        <!-- Active bar indicator -->
                        <span
                            v-if="currentTab === 'all'"
                            class="absolute bottom-0 left-0 right-0 h-[3px] rounded-t-[3px] bg-[#C2410C]"
                        ></span>
                    </button>

                    <!-- Tab Nelayan -->
                    <button
                        type="button"
                        @click="switchTab('nelayan')"
                        class="relative flex h-[68px] items-center gap-2 pb-1 text-[11px] font-extrabold transition focus:outline-none"
                        :class="currentTab === 'nelayan' ? 'text-[#C2410C]' : 'text-[#4A5F62] hover:text-[#14282B]'"
                    >
                        <span>Nelayan</span>
                        <span
                            class="inline-flex h-5 min-w-[22px] items-center justify-center rounded-full px-1.5 text-[8px] font-extrabold"
                            :class="currentTab === 'nelayan' ? 'bg-[#FAE6DD] text-[#C2410C]' : 'bg-[#F3F2EE] text-[#4A5F62]'"
                        >
                            {{ counts.nelayan }}
                        </span>
                        <span
                            v-if="currentTab === 'nelayan'"
                            class="absolute bottom-0 left-0 right-0 h-[3px] rounded-t-[3px] bg-[#C2410C]"
                        ></span>
                    </button>

                    <!-- Tab Customer -->
                    <button
                        type="button"
                        @click="switchTab('customer')"
                        class="relative flex h-[68px] items-center gap-2 pb-1 text-[11px] font-extrabold transition focus:outline-none"
                        :class="currentTab === 'customer' ? 'text-[#C2410C]' : 'text-[#4A5F62] hover:text-[#14282B]'"
                    >
                        <span>Customer</span>
                        <span
                            class="inline-flex h-5 min-w-[22px] items-center justify-center rounded-full px-1.5 text-[8px] font-extrabold"
                            :class="currentTab === 'customer' ? 'bg-[#FAE6DD] text-[#C2410C]' : 'bg-[#F3F2EE] text-[#4A5F62]'"
                        >
                            {{ counts.customer }}
                        </span>
                        <span
                            v-if="currentTab === 'customer'"
                            class="absolute bottom-0 left-0 right-0 h-[3px] rounded-t-[3px] bg-[#C2410C]"
                        ></span>
                    </button>
                </div>

                <!-- 2. Sub-Header: Info & Status Pill -->
                <div class="flex flex-col gap-3 border-b border-[#E4E0D8]/60 px-6 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-[12px] font-bold text-[#14282B]">Daftar Pengguna</h2>
                        <p class="text-[9px] font-normal text-[#4A5F62]">
                            {{ users.length }} akun ditemukan
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <!-- Search Box Sederhana -->
                        <div class="relative flex items-center">
                            <svg
                                class="absolute left-3 h-3.5 w-3.5 text-[#738587]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                            >
                                <circle cx="11" cy="11" r="8" />
                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            </svg>
                            <input
                                v-model="searchQuery"
                                @keyup.enter="applyFilter"
                                type="text"
                                placeholder="Cari nama atau email..."
                                class="h-[32px] w-[200px] rounded-lg border border-[#E4E0D8] bg-[#FBFAF8] pl-8 pr-3 text-[10px] text-[#14282B] placeholder:text-[#4A5F62]/60 focus:border-[#C2410C] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                            />
                        </div>

                        <!-- Pill Pengguna Aktif (Mockup) -->
                        <div
                            class="inline-flex h-[28px] items-center gap-1.5 rounded-full bg-[#D3F0DC] px-2.5 text-[9px] font-extrabold text-[#14532D]"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-[#14532D]"></span>
                            <span>{{ counts.active }} Pengguna Aktif</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Tabel Pengguna (Mockup) -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-[#F3F2EE] text-[8px] font-extrabold uppercase tracking-[0.35px] text-[#4A5F62]">
                                <th class="h-[43px] px-5 font-extrabold">Nama</th>
                                <th class="h-[43px] px-5 font-extrabold">Email</th>
                                <th class="h-[43px] px-5 font-extrabold">Peran</th>
                                <th class="h-[43px] px-5 font-extrabold">Status</th>
                                <th class="h-[43px] px-5 text-center font-extrabold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E4E0D8]">
                            <tr
                                v-for="user in users"
                                :key="user.user_id"
                                class="transition hover:bg-[#FAF9F7]"
                            >
                                <!-- Kolom 1: Nama & Avatar -->
                                <td class="h-[65px] px-5">
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="flex h-[35px] w-[35px] shrink-0 items-center justify-center rounded-full bg-[#E4EDED] text-[9px] font-extrabold text-[#0F2F33]"
                                        >
                                            {{ user.initials }}
                                        </div>
                                        <span class="text-[10px] font-extrabold text-[#14282B]">
                                            {{ user.name }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Kolom 2: Email -->
                                <td class="h-[65px] px-5 text-[10px] font-semibold text-[#4A5F62]">
                                    {{ user.email }}
                                </td>

                                <!-- Kolom 3: Peran (Nelayan / Customer Badge) -->
                                <td class="h-[65px] px-5">
                                    <span
                                        v-if="user.role === 'nelayan'"
                                        class="inline-flex h-[27px] items-center rounded-full bg-[#D6E4F2] px-2.5 text-[8px] font-extrabold text-[#1E3A5F]"
                                    >
                                        Nelayan
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex h-[27px] items-center rounded-full bg-[#F6E6B8] px-2.5 text-[8px] font-extrabold text-[#5A4300]"
                                    >
                                        Customer
                                    </span>
                                </td>

                                <!-- Kolom 4: Status (Aktif / Diblokir Badge) -->
                                <td class="h-[65px] px-5">
                                    <span
                                        v-if="user.status === 'active'"
                                        class="inline-flex h-[27px] items-center gap-1.5 rounded-full bg-[#D3F0DC] px-2.5 text-[8px] font-extrabold text-[#14532D]"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#14532D]"></span>
                                        <span>Aktif</span>
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex h-[27px] items-center gap-1.5 rounded-full bg-[#F8D7D3] px-2.5 text-[8px] font-extrabold text-[#7A1F14]"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#7A1F14]"></span>
                                        <span>Diblokir</span>
                                    </span>
                                </td>

                                <!-- Kolom 5: Aksi (Blokir / Aktifkan Button) -->
                                <td class="h-[65px] px-5 text-center">
                                    <button
                                        v-if="user.status === 'active'"
                                        type="button"
                                        @click="openStatusModal(user)"
                                        class="inline-flex h-[36px] w-[72px] items-center justify-center rounded-full border border-[#E5AAA2] bg-white text-[8px] font-extrabold text-[#7A1F14] transition hover:bg-[#FDF2F1] active:scale-95"
                                    >
                                        Blokir
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        @click="openStatusModal(user)"
                                        class="inline-flex h-[36px] w-[72px] items-center justify-center rounded-full border border-[#8FC19C] bg-white text-[8px] font-extrabold text-[#14532D] transition hover:bg-[#F0FDF4] active:scale-95"
                                    >
                                        Aktifkan
                                    </button>
                                </td>
                            </tr>

                            <!-- Empty State jika tidak ada pengguna -->
                            <tr v-if="users.length === 0">
                                <td colspan="5" class="py-12 text-center text-[#4A5F62]">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="h-10 w-10 text-[#A7AFAE]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <p class="mt-2 text-[12px] font-bold text-[#14282B]">Belum ada pengguna ditemukan</p>
                                        <p class="text-[10px] text-[#4A5F62]">Coba sesuaikan kata kunci pencarian atau tambah akun baru.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- 4. Footer Card (Mockup) -->
                <div class="flex h-[59px] items-center border-t border-[#E4E0D8] px-6 text-[9px] font-normal text-[#4A5F62]">
                    <span>Menampilkan {{ users.length }} dari {{ counts.all }} pengguna</span>
                </div>
            </section>
        </div>

        <!-- ═══════════════════════════════════════════════════ -->
        <!-- MODAL: US-20 Tambah Akun Nelayan dan Customer        -->
        <!-- ═══════════════════════════════════════════════════ -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isCreateModalOpen"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm"
                @click.self="closeCreateModal"
            >
                <div
                    class="w-full max-w-[500px] overflow-hidden rounded-[20px] border border-[#E4E0D8] bg-white shadow-2xl transition-all"
                >
                    <!-- Header Modal -->
                    <div class="flex items-center justify-between border-b border-[#E4E0D8] bg-[#FBFAF8] px-6 py-4">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FAE6DD] text-[#C2410C]">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <line x1="19" y1="8" x2="19" y2="14" />
                                    <line x1="22" y1="11" x2="16" y2="11" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-[14px] font-extrabold text-[#14282B]">Tambah Akun Pengguna</h3>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="closeCreateModal"
                            class="rounded-lg p-1.5 text-[#4A5F62] transition hover:bg-gray-100 hover:text-[#14282B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>

                    <!-- Form Input (AC 1: nama, email, kata sandi, peran) -->
                    <form @submit.prevent="submitCreateUser" class="space-y-4 p-6">
                        <!-- AC 3 Info: Status Otomatis Aktif -->
                        <div class="flex items-center gap-2 rounded-xl bg-[#D3F0DC]/70 border border-[#8FC19C]/40 px-3.5 py-2 text-[10px] font-semibold text-[#14532D]">
                            <svg class="h-4 w-4 shrink-0 text-[#14532D]" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                            </svg>
                            <span>Akun baru yang dibuat akan langsung berstatus <strong>Aktif</strong> (AC 3).</span>
                        </div>

                        <!-- 1. Peran Pengguna (Role) -->
                        <div>
                            <label class="block text-[11px] font-bold text-[#14282B] mb-1.5">
                                Peran Pengguna <span class="text-[#C2410C]">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    class="flex cursor-pointer items-center justify-between rounded-xl border p-3 transition"
                                    :class="form.role === 'nelayan' ? 'border-[#1E3A5F] bg-[#D6E4F2]/30 text-[#1E3A5F]' : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:bg-[#FAF9F7]'"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <input
                                            type="radio"
                                            v-model="form.role"
                                            value="nelayan"
                                            class="text-[#1E3A5F] focus:ring-[#1E3A5F]"
                                        />
                                        <div>
                                            <div class="text-[11px] font-extrabold text-[#14282B]">Nelayan</div>
                                            <div class="text-[9px] text-[#4A5F62]">Pencatat data hasil panen</div>
                                        </div>
                                    </div>
                                    <span class="inline-flex h-5 items-center rounded-full bg-[#D6E4F2] px-2 text-[8px] font-extrabold text-[#1E3A5F]">
                                        Nelayan
                                    </span>
                                </label>

                                <label
                                    class="flex cursor-pointer items-center justify-between rounded-xl border p-3 transition"
                                    :class="form.role === 'customer' ? 'border-[#5A4300] bg-[#F6E6B8]/30 text-[#5A4300]' : 'border-[#E4E0D8] bg-white text-[#4A5F62] hover:bg-[#FAF9F7]'"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <input
                                            type="radio"
                                            v-model="form.role"
                                            value="customer"
                                            class="text-[#5A4300] focus:ring-[#5A4300]"
                                        />
                                        <div>
                                            <div class="text-[11px] font-extrabold text-[#14282B]">Customer</div>
                                            <div class="text-[9px] text-[#4A5F62]">Pembeli ikan di etalase</div>
                                        </div>
                                    </div>
                                    <span class="inline-flex h-5 items-center rounded-full bg-[#F6E6B8] px-2 text-[8px] font-extrabold text-[#5A4300]">
                                        Customer
                                    </span>
                                </label>
                            </div>
                            <div v-if="form.errors.role" class="mt-1 text-[10px] font-bold text-[#C83223]">
                                {{ form.errors.role }}
                            </div>
                        </div>

                        <!-- 2. Nama Lengkap -->
                        <div>
                            <label class="block text-[11px] font-bold text-[#14282B] mb-1">
                                Nama Lengkap <span class="text-[#C2410C]">*</span>
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                placeholder="Contoh: Rahmat Hidayat"
                                class="h-[42px] w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 text-[11px] font-semibold text-[#14282B] placeholder:text-[#4A5F62]/50 focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                                :class="{ 'border-[#C83223]': form.errors.name }"
                            />
                            <div v-if="form.errors.name" class="mt-1 text-[10px] font-bold text-[#C83223]">
                                {{ form.errors.name }}
                            </div>
                        </div>

                        <!-- 3. Alamat Email (AC 2: Email harus unik) -->
                        <div>
                            <label class="block text-[11px] font-bold text-[#14282B] mb-1">
                                Alamat Email <span class="text-[#C2410C]">*</span>
                            </label>
                            <input
                                v-model="form.email"
                                type="email"
                                placeholder="Contoh: rahmat@tangkapin.id"
                                class="h-[42px] w-full rounded-xl border border-[#E4E0D8] bg-white px-3.5 text-[11px] font-semibold text-[#14282B] placeholder:text-[#4A5F62]/50 focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                                :class="{ 'border-[#C83223]': form.errors.email }"
                            />
                            <div v-if="form.errors.email" class="mt-1 text-[10px] font-bold text-[#C83223]">
                                {{ form.errors.email }}
                            </div>
                        </div>

                        <!-- 4. Kata Sandi -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-[#14282B] mb-1">
                                    Kata Sandi <span class="text-[#C2410C]">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'"
                                        placeholder="Min. 8 karakter"
                                        class="h-[42px] w-full rounded-xl border border-[#E4E0D8] bg-white pl-3.5 pr-10 text-[11px] font-semibold text-[#14282B] placeholder:text-[#4A5F62]/50 focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                                        :class="{ 'border-[#C83223]': form.errors.password }"
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#738587] hover:text-[#14282B]"
                                    >
                                        <svg v-if="!showPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                                <div v-if="form.errors.password" class="mt-1 text-[10px] font-bold text-[#C83223]">
                                    {{ form.errors.password }}
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-[#14282B] mb-1">
                                    Konfirmasi Sandi <span class="text-[#C2410C]">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="form.password_confirmation"
                                        :type="showConfirmPassword ? 'text' : 'password'"
                                        placeholder="Ulangi sandi"
                                        class="h-[42px] w-full rounded-xl border border-[#E4E0D8] bg-white pl-3.5 pr-10 text-[11px] font-semibold text-[#14282B] placeholder:text-[#4A5F62]/50 focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                                    />
                                    <button
                                        type="button"
                                        @click="showConfirmPassword = !showConfirmPassword"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#738587] hover:text-[#14282B]"
                                    >
                                        <svg v-if="!showConfirmPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Modal Actions -->
                        <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-[#E4E0D8]">
                            <button
                                type="button"
                                @click="closeCreateModal"
                                class="inline-flex h-[42px] items-center justify-center rounded-xl border border-[#E4E0D8] px-5 text-[11px] font-bold text-[#4A5F62] transition hover:bg-gray-50 active:scale-95"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex h-[42px] items-center justify-center gap-2 rounded-xl bg-[#C2410C] px-6 text-[11px] font-extrabold text-white shadow transition hover:bg-[#a83709] focus:outline-none focus:ring-2 focus:ring-[#C2410C] focus:ring-offset-1 active:scale-95 disabled:opacity-50"
                            >
                                <svg
                                    v-if="form.processing"
                                    class="h-4 w-4 animate-spin text-white"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Akun' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>

        <!-- ═══════════════════════════════════════════════════ -->
        <!-- MODAL: Konfirmasi Blokir / Aktifkan Status           -->
        <!-- ═══════════════════════════════════════════════════ -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isConfirmStatusModalOpen && selectedUserForStatus"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm"
                @click.self="closeStatusModal"
            >
                <div class="w-full max-w-[420px] rounded-[20px] border border-[#E4E0D8] bg-white p-6 shadow-2xl">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                            :class="selectedUserForStatus.status === 'active' ? 'bg-[#F8D7D3] text-[#7A1F14]' : 'bg-[#D3F0DC] text-[#14532D]'"
                        >
                            <svg v-if="selectedUserForStatus.status === 'active'" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                            <svg v-else class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-[14px] font-extrabold text-[#14282B]">
                                {{ selectedUserForStatus.status === 'active' ? 'Blokir Pengguna?' : 'Aktifkan Pengguna?' }}
                            </h3>
                            <p class="text-[10px] text-[#4A5F62]">
                                {{ selectedUserForStatus.name }} ({{ selectedUserForStatus.email }})
                            </p>
                        </div>
                    </div>

                    <p class="mt-4 text-[11px] leading-relaxed text-[#4A5F62]">
                        <span v-if="selectedUserForStatus.status === 'active'">
                            Akun ini akan diblokir dari sistem dan tidak dapat melakukan login sampai diaktifkan kembali.
                        </span>
                        <span v-else>
                            Akun ini akan diaktifkan kembali dan pengguna dapat kembali login ke sistem TangkapIN.
                        </span>
                    </p>

                    <div class="mt-6 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="closeStatusModal"
                            class="inline-flex h-[38px] items-center justify-center rounded-xl border border-[#E4E0D8] px-4 text-[10px] font-bold text-[#4A5F62] hover:bg-gray-50 active:scale-95"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="confirmToggleStatus"
                            :disabled="isUpdatingStatus"
                            class="inline-flex h-[38px] items-center justify-center rounded-xl px-5 text-[10px] font-extrabold text-white transition active:scale-95 disabled:opacity-50"
                            :class="selectedUserForStatus.status === 'active' ? 'bg-[#7A1F14] hover:bg-[#60170e]' : 'bg-[#14532D] hover:bg-[#0e3d21]'"
                        >
                            {{ isUpdatingStatus ? 'Memproses...' : (selectedUserForStatus.status === 'active' ? 'Ya, Blokir' : 'Ya, Aktifkan') }}
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </AdminLayout>
</template>

