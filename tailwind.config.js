/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{js,jsx,ts,tsx,vue}',
        './resources/js/Pages/**/*.{vue,js}',
        './resources/js/Components/**/*.{vue,js}',
    ],
    theme: {
        extend: {},
    },
    plugins: [
        require('@tailwindcss/forms'),   // if you have forms plugin (common in Jetstream)
    ],
    darkMode: 'class',
};