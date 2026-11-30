/**
 * Styles of the list of [domos-portfolio] (public/css/portfolio.css), apart from frontend.css: the list
 * renders into a shadow root and links only this file there. frontend.css is linked straight into the page
 * by [domos-list], so the list's classes must not end up in it and reach the theme's markup.
 *
 * The website's primary color: the shortcode sets the RGB channels of each shade (domos_primary_shades)
 * as CSS variables, so opacity modifiers like bg-brand-600/90 work too.
 */
const brand = Object.fromEntries(
	['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'].map((shade) => [
		shade,
		`rgb(var(--domos-portfolio-primary-${shade}) / <alpha-value>)`,
	])
)

/** @type {import('tailwindcss').Config} */
module.exports = {
	content: [
		'resources/views/frontend/adler/shortcodes/portfolio.blade.php',
		'resources/views/frontend/adler/shortcodes/portfolio/**/*.blade.php',
		'resources/views/components/icons/portfolio/**/*.blade.php',
		'resources/views/components/icons/loader.blade.php',
		'resources/views/components/icons/check.blade.php',
		'resources/js/components/portfolio/**/*.ts',
		'src/PortfolioShortcode.php',
	],
	theme: {
		extend: {
			colors: {
				brand: {
					...brand,
					// Text on primary buttons, light or dark depending on the primary color
					on: 'rgb(var(--domos-portfolio-on-primary) / <alpha-value>)',
				},
			},
		},
	},
}
