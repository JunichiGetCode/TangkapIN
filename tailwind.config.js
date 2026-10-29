import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    dark: '#0F2F33',
                    card: '#194247',
                    border: '#315257',
                    subtle: '#759397',
                    textLight: '#B7CACA',
                    orange: '#F58A5C',
                    primary: '#C2410C',
                    bg: '#F6F4F0',
                },
            },
        },
    },

    plugins: [forms],
};
