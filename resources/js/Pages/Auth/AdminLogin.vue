<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    canResetPassword: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const previewState = ref('normal'); // 'normal' | 'invalid' | 'blocked'
const isPoskoModalOpen = ref(false);

const activeError = computed(() => {
    if (previewState.value === 'invalid') {
        return 'Email atau kata sandi salah. Silakan periksa kembali kredensial Anda.';
    }
    if (previewState.value === 'blocked') {
        return 'Akun Anda telah dinonaktifkan atau diblokir. Hubungi Admin Posko untuk verifikasi lebih lanjut.';
    }
    if (form.errors.email) {
        return form.errors.email;
    }
    if (form.errors.password) {
        return form.errors.password;
    }
    return null;
});

const isEmailInvalid = computed(() => {
    return previewState.value === 'invalid' || !!form.errors.email;
});

const isPasswordInvalid = computed(() => {
    return previewState.value === 'invalid' || !!form.errors.password;
});

const setPreviewState = (state) => {
    previewState.value = state;
    if (state === 'invalid') {
        form.email = 'nelayan@posko.id';
        form.password = 'password-salah';
    } else if (state === 'blocked') {
        form.email = 'akun.diblokir@tangkapin.id';
        form.password = '••••••••';
    } else {
        form.clearErrors();
    }
};

const submit = () => {
    if (previewState.value === 'blocked') {
        return;
    }
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Portal Masuk Operasional - TangkapIN" />

    <div class="min-h-screen w-full bg-[#F6F4F0] flex flex-col lg:flex-row font-sans selection:bg-[#F58A5C]/20 selection:text-[#0F2F33]">
        <!-- LEFT PANEL (Brand Panel) -->
        <aside
            class="relative w-full lg:w-[48%] xl:w-[44%] 2xl:w-[619px] min-h-full bg-[#0F2F33] flex flex-col justify-between overflow-hidden p-8 sm:p-12 lg:p-14 xl:px-16 xl:py-12 shrink-0"
        >
            <!-- Decorative Background Concentric Rings -->
            <div
                class="pointer-events-none absolute -top-36 -right-24 sm:-top-44 sm:-right-20 w-[340px] h-[340px] rounded-full border border-[#315257]/80 opacity-60"
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-48 -left-52 sm:-bottom-64 sm:-left-64 w-[500px] h-[500px] rounded-full border border-[#315257]/80 opacity-60"
                aria-hidden="true"
            ></div>

            <!-- Top Header: Logo -->
            <div class="relative z-10 flex items-center">
                <a href="/" class="group inline-flex items-start">
                    <span class="text-2xl font-extrabold tracking-[-1.1px] text-white">
                        Tangkap<span class="text-white">IN</span>
                    </span>
                    <!-- Orange Superscript Ring -->
                    <span
                        class="ml-0.5 -mt-0.5 inline-block w-[6px] h-[6px] rounded-full border-[1.2px] border-[#F58A5C]"
                        aria-hidden="true"
                    ></span>
                </a>
            </div>

            <!-- Middle Section: Illustration & Hero Brand Content -->
            <div class="relative z-10 my-auto py-10 lg:py-8 max-w-[500px]">
                <!-- Brand Illustration Card -->
                <div
                    class="relative w-full h-[145px] bg-[#194247] border border-[#315257] rounded-[20px] overflow-hidden shadow-inner select-none mb-7"
                    role="img"
                    aria-label="Ilustrasi dermaga laut dan tangkapan nelayan TangkapIN"
                >
                    <!-- Pier / Gantry Geometry Outline -->
                    <div class="absolute left-[90px] sm:left-[110px] top-[28px] pointer-events-none">
                        <!-- Horizontal beam & hook -->
                        <div class="w-[30px] h-[24px] border-t-[1.2px] border-l-[1.2px] border-r-[1.2px] border-[#D9E4E4]/80"></div>
                        <!-- Vertical mast -->
                        <div class="absolute left-[36px] -top-[4px] w-[2px] h-[52px] bg-[#D9E4E4]/90"></div>
                    </div>

                    <!-- Sea Waves (Subtle curved lines) -->
                    <svg
                        class="absolute inset-0 w-full h-full pointer-events-none"
                        viewBox="0 0 492 145"
                        fill="none"
                        preserveAspectRatio="none"
                    >
                        <!-- Upper Wave Line -->
                        <path
                            d="M-20 102 C 120 92, 260 108, 510 99"
                            stroke="#759397"
                            stroke-width="1.1"
                            stroke-linecap="round"
                        />
                        <!-- Lower Wave Line -->
                        <path
                            d="M-40 118 C 140 108, 280 124, 520 115"
                            stroke="#759397"
                            stroke-width="1.1"
                            stroke-linecap="round"
                        />
                    </svg>

                    <!-- Orange Sun / Moon -->
                    <div
                        class="absolute right-[48px] sm:right-[56px] top-[26px] w-[38px] h-[38px] rounded-full bg-[#F58A5C] shadow-md shadow-[#F58A5C]/20"
                    ></div>

                    <!-- Swimming Fish along wave -->
                    <div class="absolute right-[118px] sm:right-[130px] top-[88px] transform -rotate-[7deg]">
                        <svg
                            class="w-[34px] h-[34px] text-[#86A8AB]"
                            viewBox="0 0 34 34"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <!-- Fish body outline -->
                            <path
                                d="M24 17C17 11 9 13 3 17C9 21 17 23 24 17Z"
                                stroke="#86A8AB"
                                stroke-width="2.3"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <!-- Fish tail -->
                            <path
                                d="M24 17L30 12V22L24 17Z"
                                stroke="#86A8AB"
                                stroke-width="2.3"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <!-- Fish eye dot -->
                            <circle cx="7.5" cy="16.5" r="1.1" fill="#86A8AB" />
                        </svg>
                    </div>
                </div>

                <!-- Tagline Badge -->
                <div class="mb-3">
                    <span
                        class="text-[11px] font-extrabold uppercase tracking-[1.7px] text-[#F58A5C]"
                    >
                        DARI LAUT UNTUK KELUARGA
                    </span>
                </div>

                <!-- Main Headline -->
                <h1
                    class="text-[34px] sm:text-[40px] lg:text-[44px] font-extrabold leading-[1.18] tracking-[-1.5px] text-white"
                >
                    Hasil laut segar,<br class="hidden sm:inline" />
                    langsung dari nelayan
                </h1>

                <!-- Subtitle / Value proposition -->
                <p class="mt-3.5 text-[14px] font-medium leading-[24px] text-[#B7CACA] max-w-[480px]">
                    Belanja hasil tangkapan pilihan dari nelayan lokal dengan kualitas yang selalu terjaga.
                </p>

                <!-- Value Highlights (Checklist) -->
                <ul class="mt-7 space-y-3.5">
                    <!-- Item 1 -->
                    <li class="flex items-center gap-3">
                        <span
                            class="w-[27px] h-[27px] min-w-[27px] rounded-full bg-[#F58A5C] flex items-center justify-center text-[#0F2F33] shadow-sm"
                        >
                            <svg class="w-3.5 h-3.5 stroke-[2.8]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <span class="text-[13px] font-bold text-[#ECF3F3]">
                            Ditimbang saat panen
                        </span>
                    </li>

                    <!-- Item 2 -->
                    <li class="flex items-center gap-3">
                        <span
                            class="w-[27px] h-[27px] min-w-[27px] rounded-full bg-[#F58A5C] flex items-center justify-center text-[#0F2F33] shadow-sm"
                        >
                            <svg class="w-3.5 h-3.5 stroke-[2.8]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <span class="text-[13px] font-bold text-[#ECF3F3]">
                            Harga transparan per Kg
                        </span>
                    </li>

                    <!-- Item 3 -->
                    <li class="flex items-center gap-3">
                        <span
                            class="w-[27px] h-[27px] min-w-[27px] rounded-full bg-[#F58A5C] flex items-center justify-center text-[#0F2F33] shadow-sm"
                        >
                            <svg class="w-3.5 h-3.5 stroke-[2.8]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </span>
                        <span class="text-[13px] font-bold text-[#ECF3F3]">
                            Pembayaran aman via Midtrans
                        </span>
                    </li>
                </ul>
            </div>

            <!-- Footer: Copyright -->
            <div class="relative z-10 pt-6 text-[10px] font-semibold text-[#78989B]">
                © 2025 TangkapIN · Laut segar, hidup lebih baik
            </div>
        </aside>

        <!-- RIGHT PANEL (Formulir Masuk) -->
        <main
            class="flex-1 min-h-screen bg-[#F6F4F0] flex flex-col justify-center items-center px-4 py-10 sm:px-8 lg:px-12"
        >
            <div class="w-full max-w-[500px]">
                <!-- Main Login Card -->
                <div
                    class="w-full bg-white border border-[#E4E0D8] rounded-[20px] shadow-[0px_18px_50px_rgba(38,57,59,0.05)] p-7 sm:p-10 lg:p-11"
                >
                    <!-- Card Header -->
                    <div>
                        <h2 class="text-[28px] font-extrabold tracking-[-0.7px] text-[#14282B] leading-tight">
                            Masuk ke TangkapIN
                        </h2>
                        <p class="mt-2 text-[13px] font-medium text-[#4A5F62] leading-[20px]">
                            Kelola hasil laut segar dalam satu tempat.
                        </p>
                    </div>

                    <!-- Status / Notification Banner -->
                    <div
                        v-if="status"
                        class="mt-4 p-3 rounded-xl bg-green-50 border border-green-200 text-[12px] font-semibold text-green-800"
                    >
                        {{ status }}
                    </div>

                    <!-- State Alert Banner (when error/blocked) -->
                    <div
                        v-if="activeError"
                        class="mt-4 p-3.5 rounded-xl text-[12px] font-semibold flex items-start gap-2.5 transition-all"
                        :class="
                            previewState === 'blocked'
                                ? 'bg-amber-50 border border-amber-200 text-amber-900'
                                : 'bg-red-50 border border-red-200 text-red-700'
                        "
                    >
                        <svg
                            class="w-4 h-4 shrink-0 mt-0.5"
                            :class="previewState === 'blocked' ? 'text-amber-600' : 'text-red-500'"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                            />
                        </svg>
                        <span>{{ activeError }}</span>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="mt-6 space-y-4">
                        <!-- Input: Email -->
                        <div>
                            <label
                                for="email"
                                class="block text-[13px] font-extrabold text-[#14282B] mb-2"
                            >
                                Email
                            </label>

                            <div
                                class="relative flex items-center w-full h-[48px] bg-white border rounded-[12px] px-3.5 transition duration-150 focus-within:ring-2 focus-within:ring-[#C2410C]/20"
                                :class="
                                    isEmailInvalid
                                        ? 'border-red-500 ring-2 ring-red-100'
                                        : 'border-[#E4E0D8] focus-within:border-[#C2410C]'
                                "
                            >
                                <!-- Email Icon -->
                                <svg
                                    class="w-5 h-5 shrink-0 transition"
                                    :class="isEmailInvalid ? 'text-red-400' : 'text-[#7C8B8D]'"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.6"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                    />
                                </svg>

                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autocomplete="username"
                                    placeholder="nama@email.com"
                                    class="w-full bg-transparent border-0 focus:ring-0 text-[13px] font-medium text-[#14282B] placeholder-[#93A0A1] p-0 ml-2.5 outline-none"
                                />
                            </div>
                        </div>

                        <!-- Input: Kata Sandi -->
                        <div>
                            <label
                                for="password"
                                class="block text-[13px] font-extrabold text-[#14282B] mb-2"
                            >
                                Kata Sandi
                            </label>

                            <div
                                class="relative flex items-center w-full h-[48px] bg-white border rounded-[12px] px-3.5 transition duration-150 focus-within:ring-2 focus-within:ring-[#C2410C]/20"
                                :class="
                                    isPasswordInvalid
                                        ? 'border-red-500 ring-2 ring-red-100'
                                        : 'border-[#E4E0D8] focus-within:border-[#C2410C]'
                                "
                            >
                                <!-- Lock Icon -->
                                <svg
                                    class="w-5 h-5 shrink-0 transition"
                                    :class="isPasswordInvalid ? 'text-red-400' : 'text-[#7C8B8D]'"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.6"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                    />
                                </svg>

                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    class="w-full bg-transparent border-0 focus:ring-0 text-[13px] font-medium text-[#14282B] placeholder-[#93A0A1] p-0 ml-2.5 outline-none"
                                />

                                <!-- Toggle Show/Hide Password -->
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="p-1 rounded-md text-[#4A5F62] hover:text-[#14282B] transition focus:outline-none focus:ring-1 focus:ring-[#C2410C]/30"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                >
                                    <!-- Eye Open -->
                                    <svg
                                        v-if="!showPassword"
                                        class="w-5 h-5"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.6"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                        />
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.6"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                        />
                                    </svg>
                                    <!-- Eye Closed / Slash -->
                                    <svg
                                        v-else
                                        class="w-5 h-5"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.6"
                                            d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"
                                        />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="form.processing || previewState === 'blocked'"
                                class="w-full h-[50px] bg-[#C2410C] hover:bg-[#a63608] active:scale-[0.99] text-white rounded-full text-[14px] font-extrabold shadow-[0px_8px_18px_rgba(194,65,12,0.15)] flex items-center justify-center transition duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <svg
                                    v-if="form.processing"
                                    class="animate-spin -ml-1 mr-2.5 h-4 w-4 text-white"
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
                                    ></circle>
                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                    ></path>
                                </svg>
                                <span>Masuk</span>
                            </button>
                        </div>
                    </form>

                    <!-- Notice: Account Created by Admin -->
                    <div class="mt-6 pt-5 border-t border-[#E4E0D8] flex items-center justify-center gap-2.5">
                        <svg
                            class="w-[17px] h-[17px] text-[#C2410C] shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.6"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                            />
                        </svg>
                        <p class="text-[11px] font-semibold text-[#4A5F62] leading-[18px]">
                            Akun dibuat oleh Admin. Hubungi posko jika belum punya akun.
                        </p>
                    </div>

                    <!-- State Variation Preview (Pratinjau State) -->
                    <div class="mt-5 pt-4 border-t border-dashed border-[#E4E0D8]">
                        <div class="text-[9px] font-extrabold uppercase tracking-[0.8px] text-[#809092] mb-2.5">
                            PRATINJAU STATE
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Button: Normal -->
                            <button
                                type="button"
                                @click="setPreviewState('normal')"
                                class="h-[30px] px-3.5 rounded-full text-[9px] font-bold transition duration-150 border"
                                :class="
                                    previewState === 'normal'
                                        ? 'bg-[#0F2F33] text-white border-[#0F2F33]'
                                        : 'bg-white text-[#4A5F62] border-[#E4E0D8] hover:border-gray-400'
                                "
                            >
                                Normal
                            </button>

                            <!-- Button: Kredensial salah -->
                            <button
                                type="button"
                                @click="setPreviewState('invalid')"
                                class="h-[30px] px-3.5 rounded-full text-[9px] font-bold transition duration-150 border"
                                :class="
                                    previewState === 'invalid'
                                        ? 'bg-[#0F2F33] text-white border-[#0F2F33]'
                                        : 'bg-white text-[#4A5F62] border-[#E4E0D8] hover:border-gray-400'
                                "
                            >
                                Kredensial salah
                            </button>

                            <!-- Button: Akun diblokir -->
                            <button
                                type="button"
                                @click="setPreviewState('blocked')"
                                class="h-[30px] px-3.5 rounded-full text-[9px] font-bold transition duration-150 border"
                                :class="
                                    previewState === 'blocked'
                                        ? 'bg-[#0F2F33] text-white border-[#0F2F33]'
                                        : 'bg-white text-[#4A5F62] border-[#E4E0D8] hover:border-gray-400'
                                "
                            >
                                Akun diblokir
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Footer Outside Card -->
                <div class="mt-5 text-center text-[11px] text-[#4A5F62] font-semibold flex items-center justify-center gap-1.5 flex-wrap">
                    <span>Ada kendala saat masuk?</span>
                    <button
                        type="button"
                        @click="isPoskoModalOpen = true"
                        class="text-[#C2410C] font-extrabold hover:underline cursor-pointer focus:outline-none"
                    >
                        Hubungi Admin Posko
                    </button>
                </div>

                <!-- Link Switch to Customer Marketplace -->
                <div class="mt-4 pt-3 border-t border-[#E4E0D8]/60 text-center">
                    <Link
                        :href="route('login')"
                        class="text-[12px] font-semibold text-[#4A5F62] hover:text-[#C2410C] inline-flex items-center gap-1.5 transition"
                    >
                        <span>← Masuk sebagai Pelanggan (Marketplace)</span>
                    </Link>
                </div>
            </div>
        </main>
    </div>

    <!-- Posko Help Modal -->
    <div
        v-if="isPoskoModalOpen"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm transition-opacity"
        @click.self="isPoskoModalOpen = false"
    >
        <div class="w-full max-w-md bg-white rounded-[20px] border border-[#E4E0D8] p-6 sm:p-7 shadow-2xl animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center justify-between pb-3 border-b border-[#E4E0D8]">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-[#F58A5C]/20 flex items-center justify-center text-[#C2410C]">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-extrabold text-[#14282B]">Bantuan & Posko TangkapIN</h3>
                </div>
                <button
                    type="button"
                    @click="isPoskoModalOpen = false"
                    class="p-1 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mt-4 space-y-3.5 text-[13px] text-[#4A5F62]">
                <p>
                    Akun nelayan, posko timbang, dan mitra dikelola langsung oleh tim administrasi posko untuk menjamin keaslian data hasil laut.
                </p>

                <div class="bg-[#F6F4F0] rounded-xl p-3.5 border border-[#E4E0D8]/80 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-[#4A5F62]">Posko Induk:</span>
                        <span class="font-bold text-[#14282B]">Pelabuhan Perikanan Samudera</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-[#4A5F62]">WhatsApp Posko:</span>
                        <a href="https://wa.me/6281234567890" target="_blank" class="font-bold text-[#C2410C] hover:underline">
                            +62 812-3456-7890
                        </a>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-[#4A5F62]">Jam Operasional:</span>
                        <span class="font-bold text-[#14282B]">05:00 - 18:00 WIB</span>
                    </div>
                </div>

                <p class="text-xs text-gray-500">
                    Jika Anda lupa kata sandi atau akun Anda terblokir, silakan datangi posko terdekat atau hubungi nomor WhatsApp di atas dengan melampirkan identitas diri.
                </p>
            </div>

            <div class="mt-6 flex justify-end">
                <button
                    type="button"
                    @click="isPoskoModalOpen = false"
                    class="px-5 py-2.5 rounded-full bg-[#0F2F33] hover:bg-[#194247] text-white text-xs font-bold transition"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
</template>
