const defaultTheme = require("tailwindcss/defaultTheme");

/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
        "./node_modules/flowbite/**/*.js",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ["Figtree", ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // 'slate-gray': '#6e878c',
                // 'outer-space': '#495555ff',
                // 'rich-black': '#121d23ff',
                // 'reseda-green': '#6a7c6cff',
                // 'dun': '#d9c0a2ff',
                // 'slate-gray-2': '#74878cff',
                // 'gunmetal': '#353d42ff',
                // 'silver': '#a6aeafff',
                'slate-gray': { DEFAULT: '#6e878c', 100: '#161b1c', 200: '#2c3638', 300: '#425154', 400: '#586c70', 500: '#6e878c', 600: '#8a9fa3', 700: '#a8b7ba', 800: '#c5cfd1', 900: '#e2e7e8' },
                'outer-space': { DEFAULT: '#495555', 100: '#0f1111', 200: '#1d2222', 300: '#2c3333', 400: '#3a4444', 500: '#495555', 600: '#697b7b', 700: '#8d9e9e', 800: '#b3bebe', 900: '#d9dfdf' },
                'rich-black': { DEFAULT: '#121d23', 100: '#030607', 200: '#070b0d', 300: '#0a1114', 400: '#0e161b', 500: '#121d23', 600: '#314e5e', 700: '#50819b', 800: '#86acc1', 900: '#c2d6e0' },
                'reseda-green': { DEFAULT: '#6a7c6c', 100: '#151916', 200: '#2a322b', 300: '#3f4a41', 400: '#546356', 500: '#6a7c6c', 600: '#869888', 700: '#a4b2a6', 800: '#c2cbc3', 900: '#e1e5e1' },
                'dun': { DEFAULT: '#d9c0a2', 100: '#362716', 200: '#6b4f2c', 300: '#a17642', 400: '#c39b6b', 500: '#d9c0a2', 600: '#e0ccb4', 700: '#e8d9c7', 800: '#f0e6d9', 900: '#f7f2ec' },
                'slatish-gray': { DEFAULT: '#74878c', 100: '#171b1c', 200: '#2e3638', 300: '#465053', 400: '#5d6b6f', 500: '#74878c', 600: '#909ea2', 700: '#acb6b9', 800: '#c7cfd1', 900: '#e3e7e8' },
                'gunmetal': { DEFAULT: '#353d42', 100: '#0a0c0d', 200: '#15181a', 300: '#1f2427', 400: '#2a3034', 500: '#353d42', 600: '#57646d', 700: '#7c8c96', 800: '#a8b2b9', 900: '#d3d9dc' },
                'silver': { DEFAULT: '#a6aeaf', 100: '#202324', 200: '#414748', 300: '#616a6c', 400: '#838d8f', 500: '#a6aeaf', 600: '#b8bebf', 700: '#cacecf', 800: '#dcdfdf', 900: '#edefef' }
            },
        },
    },

    plugins: [require("@tailwindcss/forms"), require('flowbite/plugin')],
};
