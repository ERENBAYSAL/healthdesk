import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // Durum adi Blade icinde birlestirildigi icin (hd-badge--{{ status }}) Tailwind bu siniflari goremez.
    safelist: [{ pattern: /^hd-(badge|slot)--/ }],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Onest', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            // Ana sayfadaki baslik kalinligi butun sitede ayni: 800 yerine 700, 700 yerine 600.
            fontWeight: { bold: '600', extrabold: '700' },
            colors: {
                // Vurgu rengi mavi. Sayfalarda "teal" sinif adi kullanildigi icin olcek burada degistirildi.
                teal: {
                    50: '#e8f1ff', 100: '#d3e4ff', 200: '#aecdff', 300: '#8fbcff', 400: '#5e9bff', 500: '#2b76f5',
                    600: '#0a5be0', 700: '#0a4fc4', 800: '#0a3aa8', 900: '#08298c', 950: '#071b3b',
                },
                navy: {
                    50: '#f0f4f8',
                    100: '#d9e2ec',
                    200: '#bcccdc',
                    300: '#9fb3c8',
                    400: '#829ab1',
                    500: '#627d98',
                    600: '#486581',
                    700: '#334e68',
                    800: '#243b53',
                    900: '#071b3b',
                    950: '#051430',
                },
            },
            borderRadius: {
                'none': '0',
                'sm': '6px',
                DEFAULT: '8px',
                'md': '10px',
                'lg': '14px',
                'xl': '18px',
                '2xl': '24px',
                '3xl': '32px',
                'full': '9999px',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(16, 42, 67, 0.04), 0 10px 30px -14px rgba(16, 42, 67, 0.18)',
                lift: '0 2px 4px rgba(16, 42, 67, 0.05), 0 18px 40px -16px rgba(16, 42, 67, 0.28)',
            },
        },
    },

    plugins: [forms],
};
