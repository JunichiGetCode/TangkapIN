<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'light', // 'light' (background putih/terang) | 'dark' (background #0F2F33)
        validator: (value) => ['light', 'dark'].includes(value),
    },
    size: {
        type: String,
        default: 'md', // 'sm' | 'md' | 'lg' | 'xl'
        validator: (value) => ['sm', 'md', 'lg', 'xl'].includes(value),
    },
    showText: {
        type: Boolean,
        default: true,
    },
});

// Proporsi sesuai desain Figma (FishMark 68px, Font 52px, Gap 16px, Letter-spacing -2.86px / -0.055em)
const sizeConfig = computed(() => {
    const map = {
        sm: {
            wrapper: 'gap-[7px]',
            icon: 'h-[28px] w-[28px]',
            text: 'text-[21px]',
        },
        md: {
            wrapper: 'gap-[9px]',
            icon: 'h-[34px] w-[34px]',
            text: 'text-[26px]',
        },
        lg: {
            wrapper: 'gap-[11px]',
            icon: 'h-[40px] w-[40px]',
            text: 'text-[30px]',
        },
        xl: {
            wrapper: 'gap-[16px]',
            icon: 'h-[68px] w-[68px]',
            text: 'text-[52px]',
        },
    };
    return map[props.size] || map.md;
});

const colors = computed(() => {
    if (props.variant === 'dark') {
        return {
            tail: '#FFFFFF',
            body: '#FFFFFF',
            eye: '#0F2F33',
            textClass: 'text-white',
        };
    }

    return {
        tail: '#F58A5C',
        body: '#0F2F33',
        eye: '#FFFFFF',
        textClass: 'text-[#0F2F33]',
    };
});
</script>

<template>
    <div
        class="inline-flex flex-row items-center select-none"
        :class="sizeConfig.wrapper"
    >
        <!-- FishMark Symbol (3-Vector Figma Geometry) -->
        <svg
            :class="sizeConfig.icon"
            class="shrink-0"
            viewBox="0 0 100 100"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <!-- Vector 1: Tail Fin -->
            <path
                d="M29.2 45.8C28.0 35.5 25.5 24.0 19.5 16.6C17.5 24.0 16.5 30.8 18.2 35.8C14.2 36.2 10.8 38.5 8.8 42.2C14.2 50.2 22.5 52.8 29.2 45.8Z"
                :fill="colors.tail"
            />
            <!-- Vector 2: Main Fish Body -->
            <path
                d="M91.4 22.0C80.5 13.8 65.5 15.8 55.5 30.5C48.0 41.0 47.0 59.5 36.5 62.2C31.2 63.5 27.2 59.2 25.0 54.0C25.5 76.5 40.5 87.2 59.0 84.0C77.5 80.8 87.8 59.0 90.5 35.0C91.2 28.5 92.2 23.8 91.4 22.0Z"
                :fill="colors.body"
            />
            <!-- Vector 3: Eye -->
            <circle cx="80.79" cy="30.94" r="3.52" :fill="colors.eye" />
        </svg>

        <!-- Wordmark: TangkapIN -->
        <span
            v-if="showText"
            :class="[sizeConfig.text, colors.textClass]"
            class="font-sans font-extrabold leading-none tracking-[-0.055em]"
        >
            TangkapIN
        </span>
    </div>
</template>
