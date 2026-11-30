/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    'resources/views/**/*.php',
    // The list of [domos-portfolio] has its own stylesheet (portfolio.tailwind.config.js)
    '!resources/views/frontend/adler/shortcodes/portfolio.blade.php',
    '!resources/views/frontend/adler/shortcodes/portfolio/**',
    '!resources/views/components/icons/portfolio/**',
  ],
  theme: {
    extend: {},
  },
  plugins: [],
}

