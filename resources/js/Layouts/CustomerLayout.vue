<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/BrandLogo.vue';

const props = defineProps({
    activeMenu: {
        type: String,
        default: 'keranjang', // 'beranda' | 'katalog' | 'keranjang' | 'pesanan'
    },
    cartCount: {
        type: Number,
        default: null,
    },
    searchPlaceholder: {
        type: String,
        default: 'Apa yang mau dicari ...',
    },
    initialSearch: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['search']);

const page = usePage();
const isMobileSidebarOpen = ref(false);
const searchInput = ref(props.initialSearch || '');
const showNotifications = ref(false);
const notificationMenuRef = ref(null);
const notifications = computed(() => page.props.notifications || { count: 0, items: [] });

watch(
    () => props.initialSearch,
    (value) => {
        if ((value || '') !== searchInput.value) {
            searchInput.value = value || '';
        }
    }
);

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
    name: 'Customer',
    role: 'customer',
    email: 'customer@tangkapin.id',
});

const userInitials = computed(() => {
    const name = (user.value.name || 'CS').trim();
    const parts = name.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.substring(0, 2).toUpperCase();
});

// Safe route resolver agar tetap aman sebelum rute rekan tim (Katalog/Keranjang/Pesanan) di-merge
const resolveHref = (routeName, fallbackUrl) => {
    try {
        if (typeof route === 'function' && route().has(routeName)) {
            return route(routeName);
        }
    } catch {
        // fallback
    }
    return fallbackUrl;
};

const effectiveCartCount = computed(() => {
    if (props.cartCount !== null && props.cartCount !== undefined) {
        return Number(props.cartCount);
    }
    return Number(page.props.cartCount || 0);
});

const navItems = computed(() => [
    {
        key: 'beranda',
        name: 'Beranda',
        href: resolveHref('customer.katalog', '/katalog'),
    },
    {
        key: 'katalog',
        name: 'Katalog',
        href: resolveHref('customer.katalog', '/katalog'),
    },
    {
        key: 'keranjang',
        name: 'Keranjang',
        href: resolveHref('cart.index', '/cart'),
        badge: effectiveCartCount.value,
    },
    {
        key: 'pesanan',
        name: 'Pesanan',
        href: resolveHref('customer.pesanan', '/pesanan'),
    },
]);

const currentPath = computed(() => {
    const raw = page.url || '';
    const clean = raw.split('?')[0];
    return clean === '/' ? '/' : clean.replace(/\/+$/, '');
});

const resolvedActiveMenu = computed(() => {
    const path = currentPath.value;
    if (path === '/katalog' || path.startsWith('/katalog/')) return 'katalog';
    if (path === '/cart' || path.startsWith('/cart/')) return 'keranjang';
    if (path === '/checkout' || path.startsWith('/checkout/')) return 'keranjang';
    if (
        path === '/pesanan' ||
        path.startsWith('/pesanan/') ||
        path === '/customer/pesanan' ||
        path.startsWith('/customer/pesanan/')
    ) {
        return 'pesanan';
    }
    if (path === '/dashboard' || path === '/beranda') return 'beranda';
    return props.activeMenu;
});

const orderNotificationHref = (orderId) => {
    try {
        if (typeof route === 'function' && route().has('customer.pesanan.show')) {
            return route('customer.pesanan.show', orderId);
        }
    } catch {
        // fallback
    }
    return `/pesanan/${orderId}`;
};

const isItemActive = (item) => resolvedActiveMenu.value === item.key;
</script>

<template>
    <div class="min-h-screen bg-[#F6F4F0] font-sans text-[#14282B] antialiased">
        <!-- Mobile Top Bar -->
        <div
            class="fixed inset-x-0 top-0 z-50 flex h-16 items-center justify-between border-b border-[#315257] bg-[#0F2F33] px-4 text-white lg:hidden"
        >
            <Link :href="resolveHref('customer.katalog', '/katalog')" class="inline-flex items-center">
                <BrandLogo variant="dark" size="sm" />
            </Link>
            <button
                type="button"
                @click="isMobileSidebarOpen = !isMobileSidebarOpen"
                class="rounded-lg p-2 text-[#C8D6D6] hover:bg-white/10 hover:text-white"
                aria-label="Toggle navigasi"
            >
                <svg v-if="!isMobileSidebarOpen" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg v-else class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Mobile Backdrop -->
        <div
            v-if="isMobileSidebarOpen"
            class="fixed inset-0 z-30 bg-black/40 lg:hidden"
            @click="isMobileSidebarOpen = false"
        ></div>

        <!-- Sidebar Customer (Width 240px, Background #0F2F33 sesuai Mockup) -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-40 flex w-[240px] flex-col justify-between bg-[#0F2F33] px-5 py-8 text-white transition-transform duration-200 lg:translate-x-0',
                isMobileSidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div>
                <!-- Brand Logo -->
                <div class="px-1">
                    <Link :href="resolveHref('customer.katalog', '/katalog')" class="inline-flex items-center">
                        <BrandLogo variant="dark" size="md" />
                    </Link>
                </div>

                <!-- Section Label: BELANJA HASIL LAUT -->
                <div class="pt-10 pb-3 px-3">
                    <span class="text-[10px] font-bold tracking-[1.12px] text-[#86A4A6] uppercase">
                        BELANJA HASIL LAUT
                    </span>
                </div>

                <!-- Navigation Utama -->
                <nav class="space-y-1.5" aria-label="Navigasi utama">
                    <Link
                        v-for="item in navItems"
                        :key="item.key"
                        :href="item.href"
                        @click="isMobileSidebarOpen = false"
                        class="relative flex h-[48px] items-center justify-between rounded-[12px] px-[14px] text-[12px] font-semibold transition-all duration-150"
                        :class="
                            isItemActive(item)
                                ? 'bg-[#C2410C] text-white shadow-[0px_6px_16px_rgba(7,27,29,0.28)]'
                                : 'text-[#C8D6D6] hover:bg-white/[0.08] hover:text-white'
                        "
                    >
                        <div class="flex items-center gap-3">
                            <!-- Beranda (Storefront) Icon -->
                            <svg
                                v-if="item.key === 'beranda'"
                                class="h-5 w-5 shrink-0"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M3 9l2-5h14l2 5" />
                                <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0" />
                                <path d="M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8" />
                            </svg>

                            <!-- Katalog (Shopping Bag) Icon -->
                            <svg
                                v-else-if="item.key === 'katalog'"
                                class="h-5 w-5 shrink-0"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                                <path d="M3 6h18" />
                                <path d="M16 10a4 4 0 0 1-8 0" />
                            </svg>

                            <!-- Keranjang (Cart) Icon -->
                            <svg
                                v-else-if="item.key === 'keranjang'"
                                class="h-5 w-5 shrink-0"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <circle cx="8" cy="20" r="1.5" />
                                <circle cx="17" cy="20" r="1.5" />
                                <path d="M2.5 3h2.4l2.2 11.2a1.8 1.8 0 0 0 1.8 1.4h8.5a1.8 1.8 0 0 0 1.7-1.3L21 7H6" />
                            </svg>

                            <!-- Pesanan (Receipt / Order) Icon -->
                            <svg
                                v-else
                                class="h-5 w-5 shrink-0"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <rect x="4" y="3" width="16" height="18" rx="2" />
                                <line x1="8" y1="8" x2="16" y2="8" />
                                <line x1="8" y1="12" x2="16" y2="12" />
                                <line x1="8" y1="16" x2="13" y2="16" />
                            </svg>

                            <span>{{ item.name }}</span>
                        </div>

                        <!-- Badge Jumlah Item Keranjang (#F58A5C / #0F2F33) -->
                        <span
                            v-if="item.badge && item.badge > 0"
                            class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-[#F58A5C] px-1.5 text-[10px] font-extrabold text-[#0F2F33]"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>
                </nav>
            </div>

            <!-- Bagian Bawah Sidebar: Logout & Kartu Profil Customer -->
            <div class="pt-6">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="flex h-[48px] w-full items-center gap-3 rounded-[12px] px-[14px] text-[12px] font-semibold text-[#F58A5C] transition hover:bg-white/[0.08]"
                >
                    <svg
                        class="h-5 w-5 shrink-0 text-[#F58A5C]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                    <span>Logout</span>
                </Link>

                <!-- Kartu Profil Customer (#194247 border #315257 sesuai Mockup) -->
                <div
                    class="mt-4 flex items-center gap-2.5 rounded-[16px] border border-[#315257] bg-[#194247] p-3"
                >
                    <div
                        class="flex h-[36px] w-[36px] shrink-0 items-center justify-center rounded-full bg-[#F58A5C] text-[10px] font-extrabold text-[#0F2F33]"
                    >
                        {{ userInitials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[12px] font-bold leading-4 text-white">
                            {{ user.name }}
                        </p>
                        <p class="mt-0.5 text-[10px] font-medium leading-[15px] text-[#86A4A6] capitalize">
                            {{ user.role || 'Customer' }}
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Area (Offset left 240px pada Desktop sesuai Mockup) -->
        <div class="pt-16 lg:pl-[240px] lg:pt-0">
            <!-- Header Top Bar (Height 76px, Background #FBFAF8, Border #E4E0D8) -->
            <header
                class="sticky top-16 z-20 flex h-[76px] items-center justify-between gap-4 border-b border-[#E4E0D8] bg-[#FBFAF8] px-5 sm:px-8 lg:top-0"
            >
                <!-- Search Input (Max-width 512px) -->
                <label class="flex h-[44px] w-full max-w-[512px] items-center gap-2.5 rounded-[12px] border border-[#E4E0D8] bg-white px-3.5 focus-within:border-[#0F2F33]">
                    <svg
                        class="h-5 w-5 shrink-0 text-[#4A5F62]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="11" cy="11" r="7.5" />
                        <line x1="20" y1="20" x2="16.4" y2="16.4" />
                    </svg>
                    <input
                        v-model="searchInput"
                        @input="emit('search', searchInput)"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="w-full border-0 bg-transparent p-0 text-[12px] text-[#14282B] placeholder:text-[#14282B]/50 focus:outline-none focus:ring-0"
                    />
                </label>

                <!-- Right Controls: Notification + User Profile -->
                <div class="flex shrink-0 items-center gap-3">
                    <div ref="notificationMenuRef" class="relative">
                        <button
                            type="button"
                            aria-label="Lihat notifikasi"
                            @click="showNotifications = !showNotifications"
                            class="relative flex h-[44px] w-[44px] items-center justify-center rounded-full transition hover:bg-black/[0.04]"
                        >
                            <svg
                                class="h-5 w-5 text-[#4A5F62]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                            </svg>
                            <span
                                v-if="notifications.count > 0"
                                class="absolute top-2 right-2.5 h-2 w-2 rounded-full border border-[#FBFAF8] bg-[#E7000B]"
                            ></span>
                        </button>

                        <div
                            v-if="showNotifications"
                            class="absolute right-0 z-50 mt-2 w-72 overflow-hidden rounded-2xl border border-[#E4E0D8] bg-white shadow-xl"
                        >
                            <div class="border-b border-[#E4E0D8] bg-[#FBFAF8] px-4 py-3 text-[11px] font-bold text-[#14282B]">
                                Pembaruan Status Pesanan
                            </div>
                            <div class="max-h-60 divide-y divide-[#F6F4F0] overflow-y-auto">
                                <Link
                                    v-for="item in notifications.items"
                                    :key="item.order_id"
                                    :href="orderNotificationHref(item.order_id)"
                                    @click="showNotifications = false"
                                    class="block px-4 py-3 transition hover:bg-[#FAF9F7]"
                                >
                                    <p class="text-[11px] font-bold text-[#09090B]">{{ item.title }}</p>
                                    <p class="mt-0.5 text-[10px] text-[#4A5F62]">{{ item.subtitle }}</p>
                                </Link>
                                <div
                                    v-if="notifications.items.length === 0"
                                    class="px-4 py-6 text-center text-[11px] text-[#4A5F62]"
                                >
                                    Belum ada pembaruan pesanan terbaru.
                                </div>
                            </div>
                        </div>
                    </div>

                    <Link :href="route('profile.edit')" class="hidden items-center gap-2.5 sm:flex">
                        <div
                            class="flex h-[40px] w-[40px] items-center justify-center rounded-full bg-[#0F2F33] text-[10px] font-extrabold text-white"
                        >
                            {{ userInitials }}
                        </div>
                        <div class="text-left">
                            <p class="text-[12px] font-bold leading-4 text-[#09090B]">
                                {{ user.name }}
                            </p>
                            <p class="text-[10px] font-medium leading-[15px] text-[#4A5F62] capitalize">
                                {{ user.role || 'Customer' }}
                            </p>
                        </div>
                    </Link>
                </div>
            </header>

            <!-- Page Body -->
            <main class="mx-auto max-w-[1536px] px-5 py-7 sm:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
