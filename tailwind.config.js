import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // x-badge menyusun kelas 'badge-{status}' secara dinamis, jadi tidak terdeteksi saat purge.
    safelist: [{ pattern: /^badge-/ }],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: {
                    900: '#1C2521',
                    700: '#3A4440',
                    500: '#5B625C',
                    400: '#8B8F86',
                },
                paper: {
                    DEFAULT: '#F7F6F2',
                    100: '#F1EFE9',
                },
                primary: {
                    50: '#EAF1EE',
                    100: '#D3E3DD',
                    300: '#7FA89C',
                    500: '#2F5D57',
                    600: '#244943',
                    700: '#1B3733',
                },
                border: {
                    DEFAULT: '#DEDAD0',
                },
                status: {
                    draft: '#8A8A82',
                    'draft-bg': '#F1F0EC',
                    diajukan: '#B6742B',
                    'diajukan-bg': '#FBF1E3',
                    dikirim: '#3A6EA5',
                    'dikirim-bg': '#E9F0F7',
                    dikembalikan: '#B3503C',
                    'dikembalikan-bg': '#FBEBE7',
                    divalidasi: '#3F7A52',
                    'divalidasi-bg': '#EAF3EC',
                },
                perubahan: {
                    masuk: '#2F7A4F',
                    'masuk-bg': '#E6F3EB',
                    keluar: '#B3503C',
                    'keluar-bg': '#FBEBE7',
                    mutasi: '#3A6EA5',
                    'mutasi-bg': '#E9F0F7',
                    pangkat: '#6B4FA0',
                    'pangkat-bg': '#EFEAF7',
                    jabatan: '#B6742B',
                    'jabatan-bg': '#FBF1E3',
                    status: '#1F7A80',
                    'status-bg': '#E4F3F3',
                    tetap: '#8A8A82',
                    'tetap-bg': '#F1F0EC',
                },
            },
            borderRadius: {
                sm: '4px',
                DEFAULT: '6px',
                md: '8px',
            },
        },
    },

    plugins: [forms],
};
