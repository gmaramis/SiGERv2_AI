import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
        './app/View/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Warna utama diambil dari biru-toska merpati pada logo GSJA Kairos.
                brand: {
                    50: '#eff8ff',
                    100: '#dbeefe',
                    200: '#bfe2fe',
                    300: '#93d0fd',
                    400: '#5fb4f9',
                    500: '#3895f3',
                    600: '#2177e6',
                    700: '#1a61cf',
                    800: '#1b4fa7',
                    900: '#1c4584',
                    950: '#162b51',
                },
                // Warna gelap untuk sidebar dan teks utama.
                ink: {
                    700: '#1e2b45',
                    800: '#15203a',
                    900: '#0f172e',
                    950: '#0a1022',
                },
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.04)',
                raised: '0 4px 16px -4px rgb(15 23 42 / 0.10), 0 2px 4px -2px rgb(15 23 42 / 0.05)',
                pop: '0 16px 40px -12px rgb(15 23 42 / 0.25)',
            },
            borderRadius: {
                xl: '0.875rem',
                '2xl': '1.125rem',
            },
            keyframes: {
                'fade-in': {
                    from: { opacity: '0', transform: 'translateY(4px)' },
                    to: { opacity: '1', transform: 'translateY(0)' },
                },
            },
            animation: {
                'fade-in': 'fade-in 200ms ease-out backwards',
            },
        },
    },
    plugins: [],
};
