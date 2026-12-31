import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// ACE is a dark theme, so every ramp runs from dark (50) to light (900).
const ink = {
    50: '#161616', 100: '#1f1f1f', 200: '#2a2a2a', 300: '#3d3d3d', 400: '#7a7a7a',
    500: '#8f8f8f', 600: '#b8b8b8', 700: '#d0d0d0', 800: '#e6e6e6', 900: '#f5f5f5',
};

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Barlow Condensed"', '"Arial Narrow"', ...defaultTheme.fontFamily.sans],
            },
            ringOffsetColor: { DEFAULT: '#000' },
            colors: {
                gray: ink,
                slate: ink,
                panel: '#0d0d0d',
                // ACE mint: actions, links, "done" and team 1. Team 2 is white.
                court: {
                    50: '#071f1b', 100: '#0a2e28', 200: '#0e4a40', 300: '#12705f', 400: '#00b89c',
                    500: '#00f5d0', 600: '#00f5d0', 700: '#33f8dc', 800: '#7cfbe8',
                },
                warn: { 50: '#241a05', 100: '#33250a', 200: '#5c4310', 400: '#fbbf24', 500: '#fbbf24', 700: '#fcd34d', 800: '#fde68a' },
                danger: { 50: '#2a1015', 100: '#3a151c', 200: '#6b2531', 400: '#fb7185', 500: '#fb7185', 600: '#fb7185', 700: '#fda4af', 800: '#fecdd3' },
            },
        },
    },

    plugins: [forms],
};
