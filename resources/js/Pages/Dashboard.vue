<script setup>
import { onMounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    role: { type: String, default: null },
});

onMounted(() => {
    if (props.role === 'admin') {
        router.visit(route('admin.dashboard'));
    } else if (props.role === 'nelayan') {
        router.visit(route('nelayan.dashboard'));
    } else {
        router.visit('/');
    }
});
</script>

<template>
    <Head title="Mengalihkan Dashboard..." />
    <div class="flex min-h-screen items-center justify-center bg-[#F6F4F0]">
        <div class="flex items-center gap-3 rounded-2xl border border-[#E4E0D8] bg-white px-6 py-4 shadow-sm">
            <svg class="h-5 w-5 animate-spin text-[#0F2F33]" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span class="text-[12px] font-bold text-[#14282B]">Mengalihkan ke Dashboard TangkapIN...</span>
        </div>
    </div>
</template>
