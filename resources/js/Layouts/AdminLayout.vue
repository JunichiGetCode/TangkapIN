<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import BrandLogo from '@/Components/BrandLogo.vue';

const props = defineProps({
    activeMenu: {
        type: String,
        default: null,
    },
    showHeaderSearch: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const showNotifications = ref(false);
const notificationMenuRef = ref(null);
const notifications = computed(() => page.props.notifications || { count: 0, items: [] });

const handleClickOutside = (event) => {
    if (
        showNotifications.value &&
        notificationMenuRef.value &&
        !notificationMenuRef.value.contains(event.target)
    ) {
        showNotifications.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});

const user = computed(() => page.props.auth?.user || {
    name: 'Andi Rahman',
    role: 'Admin',
    email: 'admin@tangkapin.id',
});

const userInitials = computed(() =>
    (user.value.name || 'AR')
        .split(' ')
        .map((n) => n[0])
        .join('')
        .substring(0, 2)
        .toUpperCase()
);

const menuItems = [
    { name: 'Dashboard',          route: 'admin.dashboard',           urlPrefix: '/admin/dashboard',   icon: 'dashboard' },
    { name: 'Data Panen',         route: 'admin.panen.index',         urlPrefix: '/admin/data-panen',  icon: 'panen'     },
    { name: 'Etalase',            route: 'admin.products.index',      urlPrefix: '/admin/etalase',     icon: 'etalase'   },
    { name: 'Pesanan & Logistik', route: 'admin.pesanan.index',       urlPrefix: '/admin/pesanan',     icon: 'pesanan'   },
    { name: 'Penarikan',          route: 'admin.penarikan.index',     urlPrefix: '/admin/penarikan',   icon: 'penarikan' },
    { name: 'Evaluasi Ekonomi',   route: 'admin.dashboard',           hash: '#evaluasi-ekonomi',       urlPrefix: '/admin/evaluasi',    icon: 'evaluasi'  },
    { name: 'Master Data',        route: 'admin.master-data.spesies', urlPrefix: '/admin/master-data', icon: 'master'    },
    { name: 'Pengguna',           route: 'admin.pengguna.index',      urlPrefix: '/admin/pengguna',    icon: 'pengguna'  },
];

// Cek apakah menu item aktif (mendukung activeMenu prop eksplisit atau otomatis via URL)
const isActive = (item) => {
    if (props.activeMenu) {
        return props.activeMenu === item.icon || props.activeMenu === item.name;
    }
    return item.urlPrefix ? page.url.startsWith(item.urlPrefix) : false;
};
</script>

<template>
    <div class="flex min-h-screen bg-[#F6F4F0] font-sans antialiased">
        <!-- Sidebar (Width 256px / w-64, Background #0F2F33) -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col justify-between bg-[#0F2F33] text-white"
        >
            <div>
                <!-- Brand Header -->
                <div class="flex flex-col items-start px-6 pt-7 pb-6">
                    <Link :href="route('admin.dashboard')" class="inline-flex items-center">
                        <BrandLogo variant="dark" size="md" />
                    </Link>
                    <span
                        class="mt-2 text-[10px] font-bold tracking-[0.18em] text-[#849395] uppercase"
                    >
                        ADMIN HOMEPAGE
                    </span>
                </div>

                <!-- Navigation Links -->
                <nav class="mt-2 px-4">
                    <ul class="space-y-1.5">
                        <li v-for="item in menuItems" :key="item.name">
                            <Link
                                :href="route(item.route) + (item.hash || '')"
                                class="flex items-center gap-3.5 rounded-xl px-4 py-3 text-[13px] font-semibold transition-all duration-150"
                                :class="
                                    isActive(item)
                                        ? 'bg-[#C2410C] text-white shadow-[0px_7px_18px_rgba(7,27,29,0.333)]'
                                        : 'text-[#BFD0D1] hover:bg-white/[0.08] hover:text-white'
                                "
                            >
                                <!-- Dashboard Icon -->
                                <svg
                                    v-if="item.icon === 'dashboard'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                </svg>

                                <!-- Data Panen Icon -->
                                <svg
                                    v-else-if="item.icon === 'panen'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M12 2a10 10 0 0 1 10 10c0 4.5-5 8-10 10S2 16.5 2 12A10 10 0 0 1 12 2z" />
                                    <path d="M7 12c1.5-2 3.5-3 5-3s3.5 1 5 3" />
                                    <circle cx="16" cy="9" r="1" fill="currentColor" />
                                </svg>

                                <!-- Etalase Icon -->
                                <svg
                                    v-else-if="item.icon === 'etalase'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M3 9l2-5h14l2 5" />
                                    <path d="M21 9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9" />
                                    <path d="M10 13a2 2 0 0 0 4 0" />
                                </svg>

                                <!-- Pesanan & Logistik Icon -->
                                <svg
                                    v-else-if="item.icon === 'pesanan'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <rect x="1" y="3" width="15" height="13" rx="1" />
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                                    <circle cx="5.5" cy="18.5" r="2.5" />
                                    <circle cx="18.5" cy="18.5" r="2.5" />
                                </svg>

                                <!-- Penarikan / Pencairan Dana Icon -->
                                <svg
                                    v-else-if="item.icon === 'penarikan'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M21 12V7H5a2 2 0 0 1 0-4h14v4" />
                                    <path d="M3 5v14a2 2 0 0 0 2 2h16v-5" />
                                    <path d="M18 12a2 2 0 0 0 0 4h4v-4Z" />
                                </svg>

                                <!-- Evaluasi Ekonomi Icon -->
                                <svg
                                    v-else-if="item.icon === 'evaluasi'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <line x1="18" y1="20" x2="18" y2="10" />
                                    <line x1="12" y1="20" x2="12" y2="4" />
                                    <line x1="6" y1="20" x2="6" y2="14" />
                                </svg>

                                <!-- Master Data Icon -->
                                <svg
                                    v-else-if="item.icon === 'master'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <ellipse cx="12" cy="5" rx="9" ry="3" />
                                    <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3" />
                                    <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5" />
                                </svg>

                                <!-- Pengguna Icon -->
                                <svg
                                    v-else-if="item.icon === 'pengguna'"
                                    class="h-[18px] w-[18px] shrink-0"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>

                                <span class="flex-1">{{ item.name }}</span>
                                <span
                                    v-if="item.icon === 'penarikan' && (notifications.pendingPayoutsCount || 0) > 0"
                                    class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full px-1.5 text-[10px] font-extrabold"
                                    :class="
                                        isActive(item)
                                            ? 'bg-white/25 text-white'
                                            : 'bg-[#C2410C] text-white'
                                    "
                                >
                                    {{ notifications.pendingPayoutsCount }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- Footer: Logout & Version -->
            <div class="px-4 pb-6">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="flex w-full items-center gap-3.5 rounded-xl px-4 py-2.5 text-[13px] font-semibold text-[#FFB493] transition-colors hover:bg-white/[0.08]"
                >
                    <svg
                        class="h-[18px] w-[18px]"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        viewBox="0 0 24 24"
                    >
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                    <span>Log Out</span>
                </Link>
                <p class="mt-4 px-4 text-[10px] font-semibold tracking-wide text-[#5F8386]">
                    TangkapIN Admin v1.0
                </p>
            </div>
        </aside>

        <!-- Main Content Area (Offset left 256px / ml-64) -->
        <div class="ml-64 flex min-h-screen flex-1 flex-col">
            <!-- Header (Height ~88px, Background #FBFAF8, Border-bottom #E4E0D8) -->
            <header
                class="sticky top-0 z-30 flex h-[88px] items-center justify-between border-b border-[#E4E0D8] bg-[#FBFAF8] px-8"
            >
                <div>
                    <slot name="header-title">
                        <h1 class="text-[28px] font-extrabold tracking-[-0.7px] text-[#14282B]">
                            Dashboard
                        </h1>
                        <p class="text-[11px] font-semibold text-[#4A5F62]">
                            Selasa, 28 Januari 2025
                        </p>
                    </slot>
                </div>

                <!-- Right controls: Search + Notifications + Profile -->
                <div class="flex items-center gap-3.5">
                    <!-- Search Input -->
                    <div v-if="showHeaderSearch" class="relative flex items-center">
                        <svg
                            class="absolute left-3.5 h-[18px] w-[18px] text-[#738587]"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            viewBox="0 0 24 24"
                        >
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                        <input
                            type="text"
                            placeholder="Cari data panen atau pesanan..."
                            class="h-[46px] w-[310px] rounded-xl border border-[#E4E0D8] bg-white pl-10 pr-4 text-[11px] font-semibold text-[#14282B] placeholder:text-[#14282B]/50 focus:border-[#0F2F33] focus:outline-none focus:ring-1 focus:ring-[#0F2F33]"
                        />
                    </div>

                    <!-- Notification Button & Dropdown -->
                    <div ref="notificationMenuRef" class="relative">
                        <button
                            type="button"
                            aria-label="Lihat notifikasi"
                            @click="showNotifications = !showNotifications"
                            class="relative flex h-[44px] w-[44px] items-center justify-center rounded-full border border-[#E4E0D8] bg-white transition hover:bg-gray-50"
                        >
                            <svg
                                class="h-5 w-5 text-[#4A5F62]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                viewBox="0 0 24 24"
                            >
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                            </svg>
                            <span
                                v-if="notifications.count > 0"
                                class="absolute top-2.5 right-2.5 h-2 w-2 rounded-full border border-[#FBFAF8] bg-[#C83223]"
                            ></span>
                        </button>

                        <div
                            v-if="showNotifications"
                            class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-[#E4E0D8] bg-white shadow-xl"
                        >
                            <div class="flex items-center justify-between border-b border-[#E4E0D8] bg-[#FBFAF8] px-4 py-3">
                                <span class="text-[11px] font-extrabold text-[#14282B]">
                                    Notifikasi Admin
                                </span>
                                <span class="rounded-full bg-[#F9E5DE] px-2 py-0.5 text-[9px] font-extrabold text-[#B6380C]">
                                    {{ notifications.count }} Perlu Aksi
                                </span>
                            </div>
                            <div class="max-h-64 divide-y divide-[#F3F2EE] overflow-y-auto">
                                <Link
                                    v-for="item in notifications.items"
                                    :key="item.id || item.order_id || item.payout_id"
                                    :href="
                                        item.type === 'payout'
                                            ? route('admin.penarikan.index', { status: 'menunggu' })
                                            : route('admin.pesanan.index', { status: 'lunas' })
                                    "
                                    @click="showNotifications = false"
                                    class="block px-4 py-3 transition hover:bg-[#FAF9F7]"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-[11px] font-bold text-[#14282B]">{{ item.title }}</p>
                                        <span
                                            class="shrink-0 rounded-full px-2 py-0.5 text-[8px] font-extrabold uppercase"
                                            :class="
                                                item.type === 'payout'
                                                    ? 'bg-[#FFF2D6] text-[#8A6118]'
                                                    : 'bg-[#D3F0DC] text-[#14532D]'
                                            "
                                        >
                                            {{ item.type === 'payout' ? 'Payout' : 'Lunas' }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-[10px] text-[#4A5F62]">{{ item.subtitle }}</p>
                                </Link>
                                <div
                                    v-if="notifications.items.length === 0"
                                    class="px-4 py-6 text-center text-[11px] text-[#4A5F62]"
                                >
                                    Belum ada notifikasi pesanan atau pencairan baru.
                                </div>
                            </div>
                            <div class="grid grid-cols-2 divide-x divide-[#E4E0D8] border-t border-[#E4E0D8] bg-[#FBFAF8]">
                                <Link
                                    :href="route('admin.pesanan.index')"
                                    @click="showNotifications = false"
                                    class="block px-3 py-2.5 text-center text-[10px] font-extrabold text-[#14282B] hover:bg-[#F6F4F0]"
                                >
                                    Pesanan
                                </Link>
                                <Link
                                    :href="route('admin.penarikan.index')"
                                    @click="showNotifications = false"
                                    class="block px-3 py-2.5 text-center text-[10px] font-extrabold text-[#C2410C] hover:bg-[#F6F4F0]"
                                >
                                    Pencairan Dana
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- User Profile Avatar & Name -->
                    <div class="flex items-center gap-3 pl-2">
                        <div
                            class="flex h-[42px] w-[42px] items-center justify-center rounded-full bg-[#0F2F33] text-[11px] font-extrabold text-white"
                        >
                            {{ userInitials }}
                        </div>
                        <div class="flex flex-col">
                            <span class="text-[11px] font-bold text-[#14282B] leading-tight">
                                {{ user.name }}
                            </span>
                            <span class="text-[9px] font-semibold text-[#4A5F62] capitalize">
                                {{ user.role }}
                            </span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Body Content -->
            <main class="flex-1 p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
