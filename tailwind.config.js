import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * "brand" follows the current client's primary color. The shades are CSS
 * variables (see resources/css/app.css and the <style> tag in layouts/app),
 * generated on the server by App\Support\BrandPalette.
 */
const brandShades = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
const brand = Object.fromEntries(
    brandShades.map((shade) => [shade, `rgb(var(--brand-${shade}) / <alpha-value>)`]),
);

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './Modules/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                brand,
            },
            // Extra steps used across the views (Tailwind 3 does not ship them).
            fontSize: {
                '3xs': ['0.625rem', { lineHeight: '0.875rem' }],
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },
            boxShadow: {
                '2xs': '0 1px rgb(0 0 0 / 0.05)',
                xs: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
            },
            backdropBlur: {
                xs: '2px',
            },
            ringWidth: {
                1.5: '1.5px',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
