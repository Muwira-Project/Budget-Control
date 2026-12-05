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
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // ERGE MYFINANCE brand green
                brand: {
                    50: '#f0fdf6',
                    100: '#dcf9ea',
                    200: '#b9f0d5',
                    300: '#82e2b6',
                    400: '#46cb92',
                    500: '#1fb374',
                    600: '#12905c',
                    700: '#0f734c',
                    800: '#0f5b3f',
                    900: '#0d4b35',
                    950: '#052b1e',
                },
            },
            boxShadow: {
                card: '0 10px 25px -8px rgba(5, 43, 30, 0.08), 0 4px 10px -4px rgba(15, 23, 42, 0.04), inset 0 2px 0 0 rgba(255, 255, 255, 0.95)',
                'card-hover': '0 18px 36px -10px rgba(5, 43, 30, 0.14), 0 8px 16px -6px rgba(15, 23, 42, 0.06), inset 0 2px 0 0 rgba(255, 255, 255, 1)',
                topbar: '0 6px 20px -6px rgba(15, 23, 42, 0.07), inset 0 -1px 0 0 rgba(255, 255, 255, 0.8)',
            },
            borderRadius: {
                card: '0.875rem',
                panel: '1.125rem',
            },
        },
    },

    plugins: [forms],
};