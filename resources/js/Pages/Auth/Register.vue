<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Daftar Akun Customer - TangkapIN" />

    <div class="flex min-h-screen w-full flex-col bg-[#F6F4F0] font-sans lg:flex-row">
        <!-- LEFT PANEL: StoryPanel (Background #0F2F33) -->
        <aside
            class="relative flex w-full flex-col justify-between overflow-hidden bg-[#0F2F33] p-8 sm:p-12 lg:w-1/2 lg:min-h-screen lg:p-14 xl:px-16 xl:py-12"
        >
            <!-- Decorative concentric waves in background -->
            <div
                class="pointer-events-none absolute -top-32 -right-24 h-[340px] w-[340px] rounded-full border border-[#315257]/60"
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-48 -left-48 h-[480px] w-[480px] rounded-full border border-[#315257]/60"
                aria-hidden="true"
            ></div>

            <!-- Brand Logo -->
            <div class="relative z-10 flex items-center gap-3">
                <!-- Rotated Orange Badge with Fish Icon -->
                <div
                    class="flex h-[38px] w-[38px] -rotate-[5deg] items-center justify-center rounded-[11px] rounded-bl-[4px] bg-[#F58A5C] shadow-sm transition-transform"
                >
                    <svg
                        class="h-[22px] w-[22px] text-[#0F2F33]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M12 2a10 10 0 0 1 10 10c0 4.5-5 8-10 10S2 16.5 2 12A10 10 0 0 1 12 2z" />
                        <path d="M7 12c1.5-2 3.5-3 5-3s3.5 1 5 3" />
                        <circle cx="16" cy="9" r="1.2" fill="currentColor" />
                    </svg>
                </div>
                <span class="text-[23px] font-extrabold tracking-[-0.8px] text-white">
                    TangkapIN
                </span>
            </div>

            <!-- Center Story Content -->
            <div class="relative z-10 my-auto py-10 max-w-[500px]">
                <p class="text-[11px] font-extrabold tracking-[1.65px] text-[#F58A5C] uppercase">
                    DARI LAUT KE MEJA MAKAN
                </p>
                <h1
                    class="mt-4 text-[38px] font-extrabold leading-[1.15] tracking-[-2px] text-white sm:text-[46px]"
                >
                    Hasil laut segar, langsung dari nelayan
                </h1>
                <p class="mt-5 text-[14px] font-medium leading-[24px] text-[#B9CBCC]">
                    Belanja lebih dekat dengan sumbernya. Segar, transparan, dan terpercaya untuk seluruh keluarga Indonesia.
                </p>

                <!-- Value Proposition List -->
                <ul class="mt-8 space-y-4">
                    <li class="flex items-center gap-3.5">
                        <div
                            class="flex h-[27px] w-[27px] shrink-0 items-center justify-center rounded-full bg-[#F58A5C] text-[#0F2F33]"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <span class="text-[13px] font-semibold text-[#E8EEEE]">
                            Stok real-time dari tangkapan terbaru
                        </span>
                    </li>
                    <li class="flex items-center gap-3.5">
                        <div
                            class="flex h-[27px] w-[27px] shrink-0 items-center justify-center rounded-full bg-[#F58A5C] text-[#0F2F33]"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <span class="text-[13px] font-semibold text-[#E8EEEE]">
                            Harga jelas per Kg
                        </span>
                    </li>
                    <li class="flex items-center gap-3.5">
                        <div
                            class="flex h-[27px] w-[27px] shrink-0 items-center justify-center rounded-full bg-[#F58A5C] text-[#0F2F33]"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <span class="text-[13px] font-semibold text-[#E8EEEE]">
                            Bayar aman lewat Midtrans
                        </span>
                    </li>
                </ul>
            </div>

            <!-- Sea Illustration (Marine Waves) -->
            <div class="relative z-10 w-full overflow-hidden opacity-90">
                <svg class="h-[75px] w-full" viewBox="0 0 480 75" fill="none">
                    <path
                        d="M0 45 C 100 25, 200 60, 320 35 C 400 20, 440 40, 480 30"
                        stroke="#6C9295"
                        stroke-width="1.5"
                    />
                    <path
                        d="M10 60 C 120 40, 240 68, 360 48 C 420 40, 450 55, 480 50"
                        stroke="#F58A5C"
                        stroke-width="1.5"
                    />
                    <path
                        d="M0 68 C 140 52, 280 72, 420 58 C 450 55, 470 62, 480 60"
                        stroke="#C2D1D2"
                        stroke-width="1.2"
                        stroke-dasharray="3 3"
                    />
                </svg>
            </div>
        </aside>

        <!-- RIGHT PANEL: Register Form Card -->
        <main class="flex w-full flex-col items-center justify-center p-6 sm:p-10 lg:w-1/2 lg:min-h-screen">
            <div
                class="w-full max-w-[500px] rounded-[20px] border border-[#E4E0D8] bg-white p-8 sm:px-11 sm:py-9 shadow-[0px_18px_50px_rgba(15,47,51,0.06)]"
            >
                <!-- Title Header -->
                <div>
                    <p class="text-[11px] font-extrabold tracking-[1.65px] text-[#C2410C] uppercase">
                        BERGABUNG DENGAN TANGKAPIN
                    </p>
                    <h2 class="mt-2 text-[28px] font-extrabold tracking-[-1px] text-[#14282B]">
                        Daftar Akun Customer
                    </h2>
                </div>

                <!-- Google Register Button -->
                <div class="mt-6">
                    <button
                        type="button"
                        class="flex h-[50px] w-full items-center justify-center gap-3 rounded-full border-[1.33px] border-[#14282B] bg-white px-5 text-[13px] font-bold text-[#14282B] transition hover:bg-gray-50 focus:outline-none"
                    >
                        <!-- Google 4-Color Logo SVG -->
                        <svg class="h-5 w-5" viewBox="0 0 24 24">
                            <path
                                fill="#4285F4"
                                d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"
                            />
                            <path
                                fill="#34A853"
                                d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.36 24 12 24z"
                            />
                            <path
                                fill="#FBBC05"
                                d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 10.04 0 12s.45 3.82 1.25 5.42l4.03-3.15z"
                            />
                            <path
                                fill="#EA4335"
                                d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.36 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"
                            />
                        </svg>
                        <span>Daftar dengan Google</span>
                    </button>
                </div>

                <!-- Divider -->
                <div class="relative my-5 flex items-center justify-center">
                    <div class="h-[1px] w-full bg-[#E4E0D8]"></div>
                    <span class="absolute bg-white px-3 text-[10px] font-medium text-[#4A5F62]">
                        atau
                    </span>
                </div>

                <!-- Form -->
                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Nama Lengkap -->
                    <div>
                        <label for="name" class="block text-[12px] font-bold text-[#14282B]">
                            Nama Lengkap
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            autofocus
                            placeholder="Masukkan nama lengkap"
                            class="mt-1.5 flex h-[48px] w-full items-center rounded-xl border border-[#E4E0D8] bg-white px-4 text-[14px] font-medium text-[#14282B] placeholder:text-[#8B999B] focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                            :class="{ 'border-red-500': form.errors.name }"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-[11px] font-medium text-red-500">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-[12px] font-bold text-[#14282B]">
                            Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            placeholder="nama@email.com"
                            class="mt-1.5 flex h-[48px] w-full items-center rounded-xl border border-[#E4E0D8] bg-white px-4 text-[14px] font-medium text-[#14282B] placeholder:text-[#8B999B] focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                            :class="{ 'border-red-500': form.errors.email }"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-[11px] font-medium text-red-500">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Kata Sandi -->
                    <div>
                        <label for="password" class="block text-[12px] font-bold text-[#14282B]">
                            Kata Sandi
                        </label>
                        <div class="relative mt-1.5 flex items-center">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                placeholder="Masukkan kata sandi"
                                class="h-[48px] w-full rounded-xl border border-[#E4E0D8] bg-white pl-4 pr-12 text-[14px] font-medium text-[#14282B] placeholder:text-[#8B999B] focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                                :class="{ 'border-red-500': form.errors.password }"
                            />
                            <button
                                type="button"
                                aria-label="Lihat kata sandi"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 flex h-8 w-8 items-center justify-center rounded-lg text-[#4A5F62] hover:text-[#14282B]"
                            >
                                <!-- Eye Icon -->
                                <svg
                                    v-if="!showPassword"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <!-- Eye Off Icon -->
                                <svg
                                    v-else
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <p class="mt-1 text-[10px] font-medium text-[#4A5F62]">Minimal 8 karakter</p>
                        <p v-if="form.errors.password" class="mt-1 text-[11px] font-medium text-red-500">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Konfirmasi Kata Sandi -->
                    <div>
                        <label for="password_confirmation" class="block text-[12px] font-bold text-[#14282B]">
                            Konfirmasi Kata Sandi
                        </label>
                        <div class="relative mt-1.5 flex items-center">
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showPasswordConfirmation ? 'text' : 'password'"
                                required
                                placeholder="Ulangi kata sandi"
                                class="h-[48px] w-full rounded-xl border border-[#E4E0D8] bg-white pl-4 pr-12 text-[14px] font-medium text-[#14282B] placeholder:text-[#8B999B] focus:border-[#C2410C] focus:outline-none focus:ring-1 focus:ring-[#C2410C]"
                                :class="{ 'border-red-500': form.errors.password_confirmation }"
                            />
                            <button
                                type="button"
                                aria-label="Lihat konfirmasi kata sandi"
                                @click="showPasswordConfirmation = !showPasswordConfirmation"
                                class="absolute right-3 flex h-8 w-8 items-center justify-center rounded-lg text-[#4A5F62] hover:text-[#14282B]"
                            >
                                <svg
                                    v-if="!showPasswordConfirmation"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg
                                    v-else
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="form.errors.password_confirmation" class="mt-1 text-[11px] font-medium text-red-500">
                            {{ form.errors.password_confirmation }}
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex h-[50px] w-full items-center justify-center rounded-full bg-[#C2410C] text-[13px] font-extrabold text-white shadow-md transition hover:bg-[#a63609] focus:outline-none disabled:opacity-70"
                        >
                            {{ form.processing ? 'Mendaftarkan...' : 'Daftar' }}
                        </button>
                    </div>
                </form>

                <!-- Footer: Sudah punya akun? Masuk -->
                <div class="mt-6 border-t border-[#E4E0D8] pt-4 text-center">
                    <p class="text-[12px] font-medium text-[#4A5F62]">
                        Sudah punya akun?
                        <Link :href="route('login')" class="ml-1 font-extrabold text-[#C2410C] hover:underline">
                            Masuk
                        </Link>
                    </p>
                </div>
            </div>

            <!-- Copyright -->
            <p class="mt-6 text-center text-[10px] font-medium text-[#718184]">
                © 2025 TangkapIN. Hasil laut segar untuk Indonesia
            </p>
        </main>
    </div>
</template>
