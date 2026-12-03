import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import plugin from 'tailwindcss/plugin';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // Class strings kept in PHP (Support/DashboardUi.php, AuditActions.php).
        './app/Support/**/*.php',
    ],

    theme: {
        // The Amber look, app-wide. Every view already speaks in `indigo-*`
        // (the accent) and `gray-*` (surfaces, borders, text), so remapping
        // those two palettes restyles every page at once — no class names to
        // hunt down. Shades keep their roles: 600 is the button colour (dark
        // enough that white text stays readable), 50/100 the soft tints,
        // 300/400 the accent on dark backgrounds.
        colors: ({ colors }) => ({
            ...colors,
            indigo: {
                50: '#fff8eb',
                100: '#feefc7',
                200: '#fdd89b',
                300: '#fcc65a',
                400: '#fbbf24',
                500: '#d97706',
                600: '#b45309',
                700: '#92400e',
                800: '#78350f',
                900: '#451a03',
                950: '#2a1102',
            },
            // Warm stone instead of cool grey: cream page, sand borders,
            // near-black ink; the dark end is the dark theme's surfaces.
            gray: {
                50: '#fffaf0',
                100: '#fbf3e4',
                200: '#f1e4cc',
                300: '#e0cfb0',
                400: '#a8a196',
                500: '#78716c',
                600: '#57534e',
                700: '#3a352f',
                800: '#1c1915',
                900: '#12100d',
                950: '#0a0907',
            },
        }),
        // Square corners throughout; only fully-round shapes (avatars,
        // status dots) stay round.
        borderRadius: {
            none: '0',
            sm: '0',
            DEFAULT: '0',
            md: '0',
            lg: '0',
            xl: '0',
            '2xl': '0',
            '3xl': '0',
            full: '9999px',
        },
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // The Amber design's fixed brand colours (top bar, the
                // "current" bar in charts, page-title rule).
                brand: {
                    bar: '#f5a524',
                    edge: '#d97706',
                    hot: '#ea580c',
                    ink: '#1c1917',
                },
            },
        },
    },

    plugins: [
        forms,
        // `sidebar-collapsed:` styles apply while <html> has the
        // .sidebar-collapsed class. That class is set before first paint
        // (layouts/app.blade.php) and restored on every wire:navigate swap
        // (resources/js/app.js), so the collapsed sidebar is drawn correctly
        // straight away instead of after Alpine starts — which is what used
        // to make it flash open and the labels blink on every navigation.
        plugin(({ addVariant }) => {
            addVariant('sidebar-collapsed', '.sidebar-collapsed &');
        }),
    ],
};
