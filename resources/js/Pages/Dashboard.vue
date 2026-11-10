<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    role: { type: String, default: null },
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Dashboard Nelayan -->
                <template v-if="role === 'nelayan'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Link
                            :href="route('nelayan.pendapatan.index')"
                            class="block bg-white p-6 shadow-sm transition hover:shadow-md sm:rounded-lg"
                        >
                            <p class="text-lg font-semibold text-gray-900">Pendapatan Saya</p>
                            <p class="mt-1 text-sm text-gray-500">
                                Lihat rincian pendapatan dari tangkapan yang sudah terjual.
                            </p>
                            <p class="mt-4 text-sm font-medium text-sky-700">Buka rincian &rarr;</p>
                        </Link>
                    </div>
                </template>

                <!-- Tampilan bawaan untuk role lain -->
                <div v-else class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">You're logged in!</div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>