import forms from '@tailwindcss/forms';

// Colours come from CSS variables in resources/css/app.css:
// light mode = design A "Clean Light", dark mode = design B "Night Market".
const c = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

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
            colors: {
                canvas: c('canvas'),            // page background
                surface: c('surface'),          // cards, header, sidebar
                'surface-2': c('surface-2'),    // inputs, table headers, hover
                line: c('line'),                // borders
                ink: c('ink'),                  // main text
                'ink-2': c('ink-2'),            // menu links, labels
                muted: c('muted'),              // secondary text
                primary: c('primary'),
                'primary-strong': c('primary-strong'),
                'primary-soft': c('primary-soft'),
                'on-primary': c('on-primary'),  // text on a primary button
                hot: c('hot'),                  // discount / count badges
                'hot-soft': c('hot-soft'),
                success: c('success'),
                'success-soft': c('success-soft'),
                warning: c('warning'),
                'warning-soft': c('warning-soft'),
                danger: c('danger'),
                'danger-soft': c('danger-soft'),
            },
            fontFamily: {
                sans: ['var(--font-body)'],
                display: ['var(--font-display)'],
            },
            borderRadius: {
                ui: 'var(--radius)',            // buttons, inputs
                card: 'var(--radius-card)',     // cards, tables
            },
        },
    },

    plugins: [forms],
};
