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
                // Bộ nhận diện "Hộ chiếu xê dịch" của trang chủ
                display: ['Fraunces', 'Georgia', ...defaultTheme.fontFamily.serif],
                hand: ['Caveat', 'cursive'],
            },
            colors: {
                paper: {
                    DEFAULT: '#FBF6EE',
                    50: '#FFFDF9',
                    100: '#FBF6EE',
                    200: '#F3E9D8',
                    300: '#E6D5BA',
                },
                ink: {
                    DEFAULT: '#14213D',
                    700: '#1F2F52',
                    800: '#18264A',
                    900: '#0E1830',
                },
                stamp: {
                    gold: '#E0A526',
                    teal: '#1F8A8A',
                },
            },
            backgroundImage: {
                'paper-grain': 'radial-gradient(rgba(20,33,61,0.06) 1px, transparent 1px)',
            },
        },
    },

    plugins: [forms],
};
