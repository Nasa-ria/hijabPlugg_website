import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './app/Models/*.php', // order status badge colours
    ],
    theme: {
        extend: {
            fontFamily: {
                // Poppins everywhere (same as the admin). Montserrat is next only to draw the cedi sign ₵,
                // which Poppins' Latin file doesn't have.
                sans: ['Poppins', '"Montserrat Variable"', 'Montserrat', ...defaultTheme.fontFamily.sans],
                script: ['Parisienne', 'cursive'],
                // Headings use Poppins too, like the admin
                serif: ['Poppins', '"Montserrat Variable"', ...defaultTheme.fontFamily.sans],
                // Craft section only (home page)
                craft: ['Jost', ...defaultTheme.fontFamily.sans],
                'craft-display': ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                // Brand palette: dark plum #3A1234 · bright rose #E0708A · porcelain #fffdf5

                // Plum: headings, links, dark sections
                brand: {
                    50: '#f8eef2',
                    100: '#f0dce4',
                    200: '#e2bccb',
                    300: '#c993aa',
                    400: '#a56580',
                    500: '#7e3f62',
                    600: '#66304f',
                    700: '#521f43',
                    800: '#46183b',
                    900: '#3a1234', // Dark plum
                    light: '#fffdf5', // Porcelain (page background)
                    gold: '#dfc980',  // Champagne gold
                    goldhover: '#c5a85c',
                    dark: '#3a1234',  // Dark plum (dark sections, footer, headings)
                    ivory: '#fffdf5', // Porcelain text on dark plum
                },
                // Bright rose: buttons and icons
                accent: {
                    50: '#fdf2f5',
                    100: '#fbe3ea',
                    200: '#f7c6d3',
                    300: '#f0a2b5',
                    400: '#e8849c',
                    500: '#e0708a', // Bright rose
                    600: '#c2506b', // Deeper rose for small text and hover (readable contrast)
                    700: '#a13d56',
                    800: '#833247',
                    900: '#6a2b3c',
                },
                // Butter: backgrounds and soft panels
                cream: {
                    50: '#fffffd',
                    100: '#fffdf5', // Butter
                    200: '#fffaea',
                    300: '#fdf3d4',
                    400: '#f8e8b4',
                    500: '#eed492',
                },
            },
        },
    },
    plugins: [],
};
