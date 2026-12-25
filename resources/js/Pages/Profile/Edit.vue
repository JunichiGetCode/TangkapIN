<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import NelayanLayout from '@/Layouts/NelayanLayout.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';
import InputError from '@/Components/InputError.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const role = computed(() => user.value.role || 'customer');

// Avatar initials
const userInitials = computed(() => {
    const name = user.value.name || 'Nelayan';
    const parts = name.trim().split(/\s+/);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.substring(0, 2).toUpperCase();
});

// Profile Form (Khusus Nelayan)
const profileForm = useForm({
    name: user.value.name || '',
    email: user.value.email || '',
});

const updateProfile = () => {
    profileForm.patch(route('profile.update'), {
        preserveScroll: true,
    });
};

// Password Form (Khusus Nelayan)
const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    passwordForm.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => {
            if (passwordForm.errors.password) {
                passwordForm.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (passwordForm.errors.current_password) {
                passwordForm.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <Head title="Profil Saya" />

    <!-- 1. Tampilan Khusus Role NELAYAN (Sesuai Desain Figma TangkapIN) -->
    <NelayanLayout v-if="role === 'nelayan'" activeMenu="profil">
        <div class="min-h-screen bg-[#F6F4F0] p-6 sm:p-9 lg:p-10 font-sans text-[#14282B]">
            <!-- Header Section -->
            <div class="border-b border-[#E4E0D8] pb-6">
                <span class="text-[9px] font-extrabold tracking-[1.2px] text-[#C2410C] uppercase">
                    AKUN NELAYAN TANGKAPIN
                </span>
                <h1 class="mt-1 text-[26px] sm:text-[28px] font-extrabold tracking-[-0.6px] text-[#14282B]">
                    Profil & Keamanan Akun
                </h1>
                <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                    Kelola data identitas nelayan, alamat email, dan keamanan kata sandi Anda.
                </p>
            </div>

            <div class="mt-8 max-w-4xl space-y-6">
                <!-- Hero Identity Card -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
                        <div class="flex items-center gap-4">
                            <!-- Large Avatar -->
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-[#F58A5C] text-xl font-extrabold text-[#0F2F33] shadow-sm">
                                {{ userInitials }}
                            </div>
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <h2 class="text-[18px] font-extrabold text-[#14282B]">
                                        {{ user.name }}
                                    </h2>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#DCE9E9] px-2.5 py-0.5 text-[10px] font-extrabold text-[#0F2F33]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#10B981]"></span>
                                        Nelayan Aktif
                                    </span>
                                </div>
                                <p class="text-[12px] font-medium text-[#4A5F62]">
                                    {{ user.email }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 border-t sm:border-t-0 sm:border-l border-[#E4E0D8] pt-4 sm:pt-0 sm:pl-6 text-[11px]">
                            <div class="flex flex-col">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-[#78989B]">Peran Akun</span>
                                <span class="font-extrabold text-[#0F2F33]">Penyetor Hasil Laut</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-[#78989B]">Status Kemitraan</span>
                                <span class="font-extrabold text-[#C2410C]">Terverifikasi Posko</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Data Diri Nelayan -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="border-b border-[#E4E0D8] pb-4">
                        <h3 class="text-[15px] font-extrabold text-[#14282B]">
                            Informasi Data Diri Nelayan
                        </h3>
                        <p class="text-[11px] font-medium text-[#4A5F62]">
                            Pastikan nama dan email aktif untuk keperluan pencatatan panen dan bagi hasil penjualan.
                        </p>
                    </div>

                    <form @submit.prevent="updateProfile" class="mt-5 space-y-4 max-w-xl">
                        <div>
                            <label for="name" class="block text-[11px] font-bold text-[#4A5F62]">
                                Nama Lengkap Nelayan
                            </label>
                            <input
                                id="name"
                                type="text"
                                v-model="profileForm.name"
                                required
                                class="mt-1.5 w-full rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#0F2F33] transition"
                            />
                            <InputError class="mt-1.5" :message="profileForm.errors.name" />
                        </div>

                        <div>
                            <label for="email" class="block text-[11px] font-bold text-[#4A5F62]">
                                Alamat Email
                            </label>
                            <input
                                id="email"
                                type="email"
                                v-model="profileForm.email"
                                required
                                class="mt-1.5 w-full rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#0F2F33] transition"
                            />
                            <InputError class="mt-1.5" :message="profileForm.errors.email" />
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <button
                                type="submit"
                                :disabled="profileForm.processing"
                                class="rounded-xl bg-[#0F2F33] px-5 py-2.5 text-[11px] font-bold text-white shadow-sm hover:bg-[#1a4449] transition disabled:opacity-50"
                            >
                                <span v-if="profileForm.processing">Menyimpan...</span>
                                <span v-else>Simpan Perubahan</span>
                            </button>

                            <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0" leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                                <span v-if="profileForm.recentlySuccessful" class="text-[11px] font-bold text-emerald-600">
                                    ✓ Data diri berhasil diperbarui
                                </span>
                            </Transition>
                        </div>
                    </form>
                </div>

                <!-- Form Kata Sandi -->
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-[0px_3px_12px_rgba(38,57,59,0.03)]">
                    <div class="border-b border-[#E4E0D8] pb-4">
                        <h3 class="text-[15px] font-extrabold text-[#14282B]">
                            Perbarui Kata Sandi
                        </h3>
                        <p class="text-[11px] font-medium text-[#4A5F62]">
                            Gunakan kombinasi sandi minimal 8 karakter agar akun nelayan Anda tetap aman.
                        </p>
                    </div>

                    <form @submit.prevent="updatePassword" class="mt-5 space-y-4 max-w-xl">
                        <div>
                            <label for="current_password" class="block text-[11px] font-bold text-[#4A5F62]">
                                Kata Sandi Saat Ini
                            </label>
                            <input
                                id="current_password"
                                ref="currentPasswordInput"
                                type="password"
                                v-model="passwordForm.current_password"
                                class="mt-1.5 w-full rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#0F2F33] transition"
                            />
                            <InputError class="mt-1.5" :message="passwordForm.errors.current_password" />
                        </div>

                        <div>
                            <label for="password" class="block text-[11px] font-bold text-[#4A5F62]">
                                Kata Sandi Baru
                            </label>
                            <input
                                id="password"
                                ref="passwordInput"
                                type="password"
                                v-model="passwordForm.password"
                                class="mt-1.5 w-full rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#0F2F33] transition"
                            />
                            <InputError class="mt-1.5" :message="passwordForm.errors.password" />
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-[11px] font-bold text-[#4A5F62]">
                                Konfirmasi Kata Sandi Baru
                            </label>
                            <input
                                id="password_confirmation"
                                type="password"
                                v-model="passwordForm.password_confirmation"
                                class="mt-1.5 w-full rounded-xl border border-[#E4E0D8] bg-[#FBFAF8] px-3.5 py-2.5 text-[12px] font-semibold text-[#14282B] focus:border-[#0F2F33] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#0F2F33] transition"
                            />
                            <InputError class="mt-1.5" :message="passwordForm.errors.password_confirmation" />
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="rounded-xl bg-[#0F2F33] px-5 py-2.5 text-[11px] font-bold text-white shadow-sm hover:bg-[#1a4449] transition disabled:opacity-50"
                            >
                                <span v-if="passwordForm.processing">Menyimpan...</span>
                                <span v-else>Perbarui Kata Sandi</span>
                            </button>

                            <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0" leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                                <span v-if="passwordForm.recentlySuccessful" class="text-[11px] font-bold text-emerald-600">
                                    ✓ Kata sandi berhasil diubah
                                </span>
                            </Transition>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </NelayanLayout>

    <!-- 2. Tampilan Role ADMIN -->
    <AdminLayout v-else-if="role === 'admin'" activeMenu="pengguna">
        <div class="min-h-screen bg-[#F6F4F0] p-6 sm:p-9 lg:p-10 font-sans text-[#14282B]">
            <div class="border-b border-[#E4E0D8] pb-6">
                <span class="text-[9px] font-extrabold tracking-[1.2px] text-[#C2410C] uppercase">
                    PENGATURAN ADMIN
                </span>
                <h1 class="mt-1 text-[26px] sm:text-[28px] font-extrabold tracking-[-0.6px] text-[#14282B]">
                    Profil Administrator
                </h1>
                <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                    Kelola data identitas dan keamanan akun admin TangkapIN.
                </p>
            </div>

            <div class="mt-8 max-w-4xl space-y-6">
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-sm">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>
                <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-sm">
                    <UpdatePasswordForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AdminLayout>

    <!-- 3. Tampilan Khusus Role CUSTOMER (Konsisten dengan Desain TangkapIN) -->
    <CustomerLayout v-else activeMenu="beranda">
        <div class="mx-auto max-w-4xl space-y-6 font-sans text-[#14282B]">
            <div class="border-b border-[#E4E0D8] pb-5">
                <span class="text-[9px] font-extrabold tracking-[1.2px] text-[#C2410C] uppercase">
                    AKUN CUSTOMER TANGKAPIN
                </span>
                <h1 class="mt-1 text-[26px] font-extrabold tracking-[-0.6px] text-[#14282B]">
                    Profil &amp; Keamanan Akun
                </h1>
                <p class="mt-1 text-[12px] font-medium text-[#4A5F62]">
                    Kelola informasi akun pelanggan dan pengaturan keamanan kata sandi Anda.
                </p>
            </div>

            <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-sm">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </div>

            <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-sm">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div class="rounded-[18px] border border-[#E4E0D8] bg-white p-6 shadow-sm">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </CustomerLayout>
</template>

