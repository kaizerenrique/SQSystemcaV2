import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // Tonos base de la paleta que pueden componerse de forma dinámica
    // (badges de reservas, pagos y documentos).
    safelist: [
        'bg-brand-500', 'text-brand-500', 'bg-accent-500', 'text-accent-500',
        'bg-success-500', 'text-success-500', 'bg-warning-500', 'text-warning-500',
        'bg-danger-500', 'text-danger-500', 'bg-info-500', 'text-info-500',
        'bg-brand-50', 'bg-accent-50', 'bg-success-50', 'bg-warning-50',
        'bg-danger-50', 'bg-info-50',
        // Badges de cumplimiento devueltos desde PHP (badgeCumplimiento).
        'text-brand-700', 'bg-warning-100', 'text-warning-800',
        'bg-info-100', 'text-info-700', 'bg-success-100', 'text-success-800',
        'bg-danger-100', 'text-danger-800', 'bg-slate-100', 'text-slate-700',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Azul institucional (basado en la escala sky de Tailwind).
                brand: {
                    50: '#f0f9ff',
                    100: '#e0f2fe',
                    200: '#bae6fd',
                    300: '#7dd3fc',
                    400: '#38bdf8',
                    500: '#0ea5e9',
                    600: '#0284c7',
                    700: '#0369a1',
                    800: '#075985',
                    900: '#0c4a6e',
                    950: '#082f49',
                },
                // Turquesa de acento (escala teal).
                accent: {
                    DEFAULT: '#14b8a6',
                    50: '#f0fdfa',
                    100: '#ccfbf1',
                    200: '#99f6e4',
                    300: '#5eead4',
                    400: '#2dd4bf',
                    500: '#14b8a6',
                    600: '#0d9488',
                    700: '#0f766e',
                    800: '#115e59',
                    900: '#134e4a',
                },
                success: {
                    50: '#f0fdf4',
                    100: '#dcfce7',
                    200: '#bbf7d0',
                    300: '#86efac',
                    400: '#4ade80',
                    500: '#22c55e',
                    600: '#16a34a',
                    700: '#15803d',
                    800: '#166534',
                    900: '#14532d',
                },
                warning: {
                    50: '#fffbeb',
                    100: '#fef3c7',
                    200: '#fde68a',
                    300: '#fcd34d',
                    400: '#fbbf24',
                    500: '#f59e0b',
                    600: '#d97706',
                    700: '#b45309',
                    800: '#92400e',
                    900: '#78350f',
                },
                danger: {
                    50: '#fef2f2',
                    100: '#fee2e2',
                    200: '#fecaca',
                    300: '#fca5a5',
                    400: '#f87171',
                    500: '#ef4444',
                    600: '#dc2626',
                    700: '#b91c1c',
                    800: '#991b1b',
                    900: '#7f1d1d',
                },
                info: {
                    50: '#eff6ff',
                    100: '#dbeafe',
                    200: '#bfdbfe',
                    300: '#93c5fd',
                    400: '#60a5fa',
                    500: '#3b82f6',
                    600: '#2563eb',
                    700: '#1d4ed8',
                    800: '#1e40af',
                    900: '#1e3a8a',
                },

                // Alias de la landing: apuntan a la nueva paleta.
                primary: '#0284C7',
                secondary: '#0EA5E9',
                dark: '#0F172A',
                light: '#F8FAFC',
            },
            borderRadius: {
                card: '0.75rem',
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.08)',
                hover: '0 4px 12px -2px rgb(15 23 42 / 0.12)',
                modal: '0 20px 45px -12px rgb(15 23 42 / 0.35)',
            },
        },
    },

    plugins: [forms, typography],
};
