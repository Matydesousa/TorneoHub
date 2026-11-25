import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#f3f5fc',
                    100: '#e6eaf8',
                    200: '#c8d2f0',
                    300: '#9fb1e2',
                    400: '#728cd2',
                    500: '#4e6bc0',
                    600: '#3b5bdb',
                    700: '#324aa3',
                    800: '#2b3e84',
                    900: '#27366d',
                    950: '#192244',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
