// El proyecto es ESM ("type": "module" en package.json). Tailwind 3.4.19
// intenta cargar este archivo con require() y falla. Se usa sintaxis ESM.
import defaultTheme from "tailwindcss/defaultTheme.js";
import plugin from "tailwindcss/plugin.js";
import forms from "@tailwindcss/forms";
import typography from "@tailwindcss/typography";

/** @type {import('tailwindcss').Config} */

const rotateX = plugin(function ({ addUtilities }) {
    addUtilities({
        '.rotate-y-180': {
            transform: 'rotateY(180deg)',
        },
    });
});
export default {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.vue",
        "node_modules/flowbite-vue/**/*.{js,jsx,ts,tsx}",
        "node_modules/flowbite/**/*.{js,jsx,ts,tsx}",
        './Modules/**/Resources/views/**/*.blade.php',
        './Modules/**/Resources/assets/js/**/*.vue',
        './Modules/**/Resources/views/**/**.blade.php',
        './Modules/**/Resources/assets/js/**/**.vue',
    ],
    darkMode: 'class',
    safelist: [
        'w-64',
        'w-1/2',
        'rounded-l-lg',
        'rounded-r-lg',
        'bg-gray-200',
        'grid-cols-4',
        'grid-cols-7',
        'h-6',
        'leading-6',
        'h-9',
        'leading-9',
        'shadow-lg',
        {
            pattern: /(bg|text|from|via|to|border|ring)-(blue|red|green|orange|purple|indigo|purple|violet|emerald|teal|rose|pink|amber|yellow)-(50|100|400|500|600|700|800|900)/,
            variants: ['dark', 'hover', 'focus', 'dark:from', 'dark:to'],
        },
    ],
    theme: {
        container: {
            center: true,
        },
        extend: {
            colors: {
                brand: {
                    navy: '#002060',
                    orange: '#f8aa4b',
                    'navy-light': '#f6f7fb',
                },
                // Los dos colores de marca salen de las variables que publica
                // el layout del panel (Configuraciones → Branding).
                primary: {
                    DEFAULT: 'rgb(var(--brand-primary) / <alpha-value>)',
                    light: 'rgb(var(--brand-primary-light) / <alpha-value>)',
                    'dark-light': 'rgba(67,97,238,.15)',
                },
                secondary: {
                    DEFAULT: 'rgb(var(--brand-secondary) / <alpha-value>)',
                    light: 'rgb(var(--brand-secondary-light) / <alpha-value>)',
                    'dark-light': 'rgb(128 93 202 / 15%)',
                },
                success: {
                    DEFAULT: '#00ab55',
                    light: '#ddf5f0',
                    'dark-light': 'rgba(0,171,85,.15)',
                },
                danger: {
                    DEFAULT: '#e7515a',
                    light: '#fff5f5',
                    'dark-light': 'rgba(231,81,90,.15)',
                },
                warning: {
                    DEFAULT: '#e2a03f',
                    light: '#fff9ed',
                    'dark-light': 'rgba(226,160,63,.15)',
                },
                info: {
                    DEFAULT: '#2196f3',
                    light: '#e7f7ff',
                    'dark-light': 'rgba(33,150,243,.15)',
                },
                dark: {
                    DEFAULT: '#3b3f5c',
                    light: '#eaeaec',
                    'dark-light': 'rgba(59,63,92,.15)',
                },
                black: {
                    DEFAULT: '#0e1726',
                    light: '#e3e4eb',
                    'dark-light': 'rgba(14,23,38,.15)',
                },
                white: {
                    DEFAULT: '#ffffff',
                    light: '#e0e6ed',
                    dark: '#888ea8',
                },
            },
            fontFamily: {
                nunito: ['Nunito', 'sans-serif'],
            },
            spacing: {
                4.5: '18px',
            },
            boxShadow: {
                '3xl': '0 2px 2px rgb(224 230 237 / 46%), 1px 6px 7px rgb(224 230 237 / 46%)',
            },
            typography: ({ theme }) => ({
                DEFAULT: {
                    css: {
                        '--tw-prose-invert-headings': theme('colors.white.dark'),
                        '--tw-prose-invert-links': theme('colors.white.dark'),
                        h1: { fontSize: '40px', marginBottom: '0.5rem', marginTop: 0 },
                        h2: { fontSize: '32px', marginBottom: '0.5rem', marginTop: 0 },
                        h3: { fontSize: '28px', marginBottom: '0.5rem', marginTop: 0 },
                        h4: { fontSize: '24px', marginBottom: '0.5rem', marginTop: 0 },
                        h5: { fontSize: '20px', marginBottom: '0.5rem', marginTop: 0 },
                        h6: { fontSize: '16px', marginBottom: '0.5rem', marginTop: 0 },
                        p: { marginBottom: '0.5rem' },
                        li: { margin: 0 },
                        img: { margin: 0 },
                    },
                },
            }),
            keyframes: {
                // Define la secuencia de la animación (cómo se mueve la flecha)
                pointRight: {
                '0%, 100%': { transform: 'translateX(0)' }, // En el inicio y al final, la flecha está en su posición original
                '50%': { transform: 'translateX(4px)' },   // A la mitad de la animación, se mueve 4px a la derecha
                }
            },
            animation: {
                // Aplica el keyframe 'pointRight' con una duración de 1 segundo,
                // una función de tiempo suave (ease-in-out) y repetición infinita
                'point-right': 'pointRight 1s ease-in-out infinite',
            }
        },
    },
    plugins: [
        forms({
            strategy: 'class',
        }),
        typography,
        rotateX,
    ],
};
