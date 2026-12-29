<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BrandLogo from '@/Components/BrandLogo.vue';

const props = defineProps({
    activeMenu: {
        type: String,
        default: null,
    },
});

const page = usePage();
const isMobileMenuOpen = ref(false);

const user = computed(() => page.props.auth?.user || {
    name: 'Pak Samidi',
    role: 'nelayan',
    email: 'nelayan@tangkapin.id',
});

const userInitials = computed(() => {
    const name = user.value.name || 'Pak Samidi';
    const parts = name.trim().split(/\s+/);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.substring(0, 2).toUpperCase();
});

const menuItems = [
    {
        name: 'Beranda',
        route: 'nelayan.dashboard',
        urlPrefix: '/nelayan/dashboard',
        icon: 'beranda',
    },
    {
        name: 'Riwayat Tangkapan',
        route: 'nelayan.riwayat-tangkapan',
        urlPrefix: '/nelayan/riwayat-tangkapan',
        icon: 'riwayat',
    },
    {
        name: 'Rincian Pendapatan',
        route: 'nelayan.pendapatan.index',
        urlPrefix: '/nelayan/pendapatan',
        icon: 'pendapatan',
    },
    {
        name: 'Penarikan Saldo',
        route: 'nelayan.penarikan.index',
        urlPrefix: '/nelayan/penarikan',
        icon: 'penarikan',
    },
    {
    name: 'Rekomendasi Ikan',
    route: 'nelayan.rekomendasi.index',
    urlPrefix: '/nelayan/rekomendasi',
    icon: 'rekomendasi',
    },
    {
        name: 'Profil Saya',
        route: 'profile.edit',
        urlPrefix: '/profile',
        icon: 'profil',
    },
];

const isActive = (item) => {
    if (props.activeMenu) {
        return props.activeMenu === item.icon || props.activeMenu === item.name;
    }
    if (item.urlPrefix) {
        return page.url.startsWith(item.urlPrefix) || (item.icon === 'beranda' && page.url === '/dashboard');
    }
    return false;
};
</script>

<template>
    <div class="flex min-h-screen bg-[#F6F4F0] font-sans antialiased text-[#14282B]">
        <!-- Mobile Header Bar -->
        <header class="fixed top-0 left-0 right-0 z-50 flex h-16 items-center justify-between border-b border-[#E4E0D8] bg-[#0F2F33] px-4 text-white lg:hidden">
            <Link :href="route('nelayan.dashboard')" class="inline-flex items-center">
                <BrandLogo variant="dark" size="sm" />
            </Link>
            <button
                type="button"
                aria-label="Buka Menu"
                @click="isMobileMenuOpen = !isMobileMenuOpen"
                class="rounded-lg p-2 text-gray-300 hover:bg-white/10 hover:text-white"
            >
                <svg v-if="!isMobileMenuOpen" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg v-else class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </header>

        <!-- Sidebar (Width 256px, Background #0F2F33) -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-40 flex w-64 flex-col justify-between bg-[#0F2F33] text-white transition-transform duration-200 lg:translate-x-0',
                isMobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
            ]"
        >
            <div class="flex flex-col h-full justify-between p-6">
                <div>
                    <!-- Logo Header -->
                    <div class="flex items-center pt-2 pb-4">
                        <Link :href="route('nelayan.dashboard')" class="inline-flex items-center">
                            <BrandLogo variant="dark" size="md" />
                        </Link>
                    </div>

                    <!-- Category Label: AKUN NELAYAN -->
                    <div class="mt-4 mb-3 px-3">
                        <span class="text-[9px] font-extrabold tracking-[1.4px] text-[#78989B] uppercase">
                            AKUN NELAYAN
                        </span>
                    </div>

                    <!-- Navigation Items -->
                    <nav class="space-y-1.5">
                        <li v-for="item in menuItems" :key="item.name" class="list-none">
                            <Link
                                :href="route(item.route)"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-[12px] font-bold transition-all duration-150"
                                :class="
                                    isActive(item)
                                        ? 'bg-[#C2410C] text-white shadow-[0px_4px_14px_rgba(194,65,12,0.25)]'
                                        : 'text-[#BFD0D1] hover:bg-white/[0.08] hover:text-white'
                                "
                                @click="isMobileMenuOpen = false"
                            >
                                <!-- Beranda (Grid) Icon -->
                                <svg
                                    v-if="item.icon === 'beranda'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>

                                <!-- Riwayat Tangkapan Icon -->
                                <svg
                                    v-else-if="item.icon === 'riwayat'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                </svg>

                                <!-- Rincian Pendapatan Icon -->
                                <svg
                                    v-else-if="item.icon === 'pendapatan'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>

                                <!-- Penarikan Saldo Icon -->
                                <svg
                                    v-else-if="item.icon === 'penarikan'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 0 1 5.5 5h13A2.5 2.5 0 0 1 21 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5v-9Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 12h5" />
                                </svg>

<!-- Rekomendasi Ikan Icon -->
<svg
    v-else-if="item.icon === 'rekomendasi'"
    class="h-5 w-5 shrink-0"
    fill="none"
    stroke="currentColor"
    viewBox="0 0 24 24"
    stroke-width="1.8"
>
    <path
        stroke-linecap="round"
        stroke-linejoin="round"
        d="M6.5 12c2-3 5-5 9-5l5 5-5 5c-4 0-7-2-9-5Zm0 0L3 8v8l3.5-4ZM14 11h.01"
    />
</svg>

                                <!-- Profil Saya Icon -->
                                <svg
                                    v-else-if="item.icon === 'profil'"
                                    class="h-5 w-5 shrink-0"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.8"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>

                                <span>{{ item.name }}</span>
                            </Link>
                        </li>
                    </nav>
                </div>

                <!-- Bottom Nelayan User Info Card (Matching Figma) -->
                <div class="mt-auto pt-6">
                    <div class="flex items-center justify-between rounded-[14px] border border-[#315257] bg-[#194247] p-3 shadow-inner">
                        <div class="flex items-center gap-2.5 overflow-hidden">
                            <!-- Initials Avatar (#F58A5C, circle) -->
                            <div class="flex h-[35px] w-[35px] shrink-0 items-center justify-center rounded-full bg-[#F58A5C] text-[10px] font-extrabold text-[#0F2F33] shadow-sm">
                                {{ userInitials }}
                            </div>
                            <div class="flex flex-col truncate">
                                <span class="truncate text-[12px] font-bold text-white">
                                    {{ user.name }}
                                </span>
                                <span class="text-[9px] font-medium text-[#9AB1B3]">
                                    Nelayan Aktif
                                </span>
                            </div>
                        </div>

                        <!-- Logout Shortcut -->
                        <Link
                            :href="route('logout.get')"
                            title="Keluar"
                            class="ml-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[#9AB1B3] hover:bg-white/10 hover:text-white transition"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </Link>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Overlay backdrop for mobile -->
        <div
            v-if="isMobileMenuOpen"
            class="fixed inset-0 z-30 bg-black/50 backdrop-blur-sm lg:hidden"
            @click="isMobileMenuOpen = false"
        ></div>

        <!-- Main Workspace Content (pl-0 on mobile, pl-64 on desktop) -->
        <div class="flex flex-1 flex-col transition-all duration-200 lg:pl-64">
            <!-- Slot for page views -->
            <main class="flex-1 min-h-screen pt-16 lg:pt-0">
                <slot />
            </main>
        </div>
    </div>
</template>
