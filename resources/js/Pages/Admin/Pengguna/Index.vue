
<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    users: {
        type: Array,
        default: () => [],
    },
    currentUserId: {
        type: String,
        default: null,
    },
    totalCount: {
        type: Number,
        default: 0,
    },
});

// Fungsi memblokir akun.
const blockUser = (user) => {
    if (!confirm(`Apakah Anda yakin ingin memblokir akun ${user.name}?`)) {
        return;
    }

    router.patch(route('admin.pengguna.block', user.user_id));
};

// Fungsi membuka blokir akun.
const unblockUser = (user) => {
    if (!confirm(`Apakah Anda yakin ingin membuka blokir akun ${user.name}?`)) {
        return;
    }

    router.patch(route('admin.pengguna.unblock', user.user_id));
};
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <AdminLayout activeMenu="pengguna">
        <template #header-title>
            <nav class="flex items-center gap-1.5 text-[11px] font-bold">
                <span class="text-[#4A5F62]">Admin</span>
                <span class="text-[#A7AFAE]">/</span>
                <span class="text-[#14282B]">Pengguna</span>
            </nav>
        </template>

        <div class="p-6">
            <h1 class="text-2xl font-extrabold text-[#14282B]">
                Manajemen Pengguna
            </h1>

            <p class="mt-2 text-sm text-gray-500">
                Total pengguna: {{ totalCount }}
            </p>

            <div class="mt-6 overflow-x-auto rounded-xl bg-white p-5 shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="p-3">Nama</th>
                            <th class="p-3">Email</th>
                            <th class="p-3">Role</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="user in users"
                            :key="user.user_id"
                            class="border-b last:border-0"
                        >
                            <td class="p-3 font-semibold">{{ user.name }}</td>
                            <td class="p-3">{{ user.email }}</td>
                            <td class="p-3">{{ user.role }}</td>

                            <td class="p-3">
                                <span
                                    :class="user.status === 'active'
                                        ? 'text-green-600'
                                        : 'text-red-600'"
                                    class="font-semibold"
                                >
                                    {{ user.status === 'active' ? 'Aktif' : 'Diblokir' }}
                                </span>
                            </td>

                            <td class="p-3">
                                <!-- Tombol blokir -->
                                <button
                                    v-if="user.status === 'active' && user.user_id !== currentUserId"
                                    @click="blockUser(user)"
                                    class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white hover:bg-red-700"
                                >
                                    Blokir
                                </button>

                                <!-- Tombol buka blokir -->
                                <button
                                    v-else-if="user.status === 'blocked' && user.user_id !== currentUserId"
                                    @click="unblockUser(user)"
                                    class="rounded-lg bg-green-600 px-3 py-2 text-xs font-bold text-white hover:bg-green-700"
                                >
                                    Buka Blokir
                                </button>

                                <!-- Akun admin yang sedang login -->
                                <span
                                    v-else
                                    class="text-xs text-gray-400"
                                >
                                    Akun Anda
                                </span>
                            </td>
                        </tr>

                        <tr v-if="users.length === 0">
                            <td colspan="5" class="p-5 text-center text-gray-400">
                                Belum ada pengguna.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
