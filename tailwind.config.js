import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Couleur principale pilotée par les variables CSS du thème de la boutique
const primary = Object.fromEntries(
    [50, 100, 200, 300, 400, 500, 600, 700, 800, 900].map((n) => [n, `rgb(var(--primary-${n}) / <alpha-value>)`]),
);

export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        // Pagination Tailwind fournie par Laravel
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/tailwind.blade.php',
    ],
    // Le gabarit écrit theme-{{ $theme }} : Tailwind ne voit pas ces noms dans les vues et les supprimerait.
    // Liste alignée sur config/thevie.php ('themes').
    safelist: ['theme-default', 'theme-blue', 'theme-green', 'theme-purple', 'theme-orange', 'theme-abaya'],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: { primary },
        },
    },
    plugins: [forms],
};
