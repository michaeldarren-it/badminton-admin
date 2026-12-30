import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Neutral ramp, shared by the "gray" and "slate" names already used in the views.
const hall = {
    50: '#f3f4f2', 100: '#e8eae7', 200: '#d8dbd6', 300: '#bcc1ba', 400: '#858c84',
    500: '#646b64', 600: '#4b524c', 700: '#373d38', 800: '#232824', 900: '#121512',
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
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Graduate', 'Rockwell', 'Georgia', 'serif'],
            },
            colors: {
                gray: hall,
                slate: hall,
                // The court mat: actions, links and "done".
                court: {
                    50: '#eaf6f0', 100: '#d0eadd', 200: '#a3d5bc', 300: '#6db994', 400: '#35986b',
                    500: '#11804f', 600: '#0a7146', 700: '#075c39', 800: '#06492e', 900: '#053822',
                },
                // Club logo: "HURA" yellow is team 1, "HORE" red is team 2.
                hura: {
                    50: '#fff9e0', 100: '#fff0b3', 200: '#ffe475', 300: '#fad53b', 400: '#f2c40c',
                    500: '#d9a900', 600: '#946f00', 700: '#745600', 800: '#5a4300',
                },
                hore: {
                    50: '#fff0ef', 100: '#ffd9d6', 200: '#ffb3ae', 300: '#fb7a72', 400: '#ee3e36',
                    500: '#dc1f1a', 600: '#c01612', 700: '#9c110e', 800: '#7c0f0d',
                },
            },
        },
    },

    plugins: [forms],
};
