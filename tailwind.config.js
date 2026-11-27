import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/View/Components/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                canvas:  'var(--canvas)',
                surface: 'var(--surface)',
                sunken:  'var(--sunken)',
                ink:     'var(--ink)',
                soft:    'var(--ink-soft)',
                faint:   'var(--ink-faint)',
                rule:    'var(--rule)',
                brand:   'var(--brand)',
                brand2:  'var(--brand-lift)',
                signal:  'var(--signal)',
                dawn:    'var(--dawn)',
                positive:'var(--positive)',
                caution: 'var(--caution)',
            },
            fontFamily: {
                display: ['Sora', ...defaultTheme.fontFamily.sans],
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            maxWidth: { shell: '1240px', reading: '68ch' },
            borderRadius: { panel: '12px', pill: '999px' },
        },
    },
    plugins: [forms, typography],
};
