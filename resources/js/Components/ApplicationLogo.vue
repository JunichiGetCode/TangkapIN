<script setup>
defineProps({
    variant: {
        type: String,
        default: 'light',
    },
});
</script>

<template>
    <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="TangkapIN">
        <!-- Vector 1: Tail Fin -->
        <path
            d="M29.2 45.8C28.0 35.5 25.5 24.0 19.5 16.6C17.5 24.0 16.5 30.8 18.2 35.8C14.2 36.2 10.8 38.5 8.8 42.2C14.2 50.2 22.5 52.8 29.2 45.8Z"
            :fill="variant === 'dark' ? '#FFFFFF' : '#F58A5C'"
        />
        <!-- Vector 2: Main Fish Body -->
        <path
            d="M91.4 22.0C80.5 13.8 65.5 15.8 55.5 30.5C48.0 41.0 47.0 59.5 36.5 62.2C31.2 63.5 27.2 59.2 25.0 54.0C25.5 76.5 40.5 87.2 59.0 84.0C77.5 80.8 87.8 59.0 90.5 35.0C91.2 28.5 92.2 23.8 91.4 22.0Z"
            :fill="variant === 'dark' ? '#FFFFFF' : '#0F2F33'"
        />
        <!-- Vector 3: Eye -->
        <circle
            cx="80.79"
            cy="30.94"
            r="3.52"
            :fill="variant === 'dark' ? '#0F2F33' : '#FFFFFF'"
        />
    </svg>
</template>
