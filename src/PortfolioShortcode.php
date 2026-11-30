<?php

namespace Domos\Core;

use Illuminate\View\ComponentAttributeBag;
use OzdemirBurak\Iris\Color\Hex;
use Throwable;

/**
 * The shortcode [domos-portfolio]: the portfolio list of immocore's page /objekte on this website, with
 * search, filters, place search and map.
 *
 * Built like [domos-list]: a Blade view of the plugin (frontend/adler/shortcodes/portfolio) with an Alpine
 * component (resources/js/components/portfolio), which loads the filter choices, texts and estates from
 * immocore's search API v3. The map is immocore's map in an iframe. Like the exposé, the list renders into
 * a shadow root with the plugin's styles, colors and fonts. This is the recommended shortcode; the older
 * [domos-list] is deprecated and will be removed in a future version.
 *
 * Attributes:
 * - language: language of the list and its exposé links, e.g. "en"; defaults to the frontend language.
 */
class PortfolioShortcode
{
	public const TAG = 'domos-portfolio';

	/** Placeholder for the estate slug in the exposé link, the same immocore expects */
	public const SLUG_PLACEHOLDER = '{slug}';

	/** Folder of the usage icons below resources/views, one Blade icon per usage id of immocore */
	public const USAGE_ICON_FOLDER = 'components/icons/portfolio/usage';

	/** Text on primary buttons as RGB channels: white on dark shades, near-black on light ones */
	public const LIGHT_TEXT_CHANNELS = '255 255 255';
	public const DARK_TEXT_CHANNELS = '3 7 18';

	/** Relative luminance (WCAG 2) of LIGHT_TEXT_CHANNELS and DARK_TEXT_CHANNELS */
	protected const LIGHT_TEXT_LUMINANCE = 1.0;
	protected const DARK_TEXT_LUMINANCE = 0.0022;

	/**
	 * @param array<string, string>|string $attributes The shortcode attributes; WordPress passes an empty string for none.
	 */
	public static function render(array|string $attributes = []): string
	{
		$domos = DOMOS::instance();
		$immocoreUrl = $domos->url();

		// Without the immocore address in the settings there is nothing to show
		if (! $immocoreUrl) {
			return '';
		}

		$attributes = shortcode_atts(['language' => ''], is_array($attributes) ? $attributes : [], self::TAG);
		$language = $attributes['language'] !== '' ? $attributes['language'] : $domos->getFrontendLanguage();
		$primaryShades = $domos->getPrimaryShades();

		return view('frontend.adler.shortcodes.portfolio', [
			'immocoreUrl' => rtrim($immocoreUrl, '/'),
			'estateUrl' => self::getEstateUrlTemplate($language),
			'language' => $language,
			// The version busts browser and CDN caches after an update, like the exposé's enqueued script
			'jsUrl' => add_query_arg('ver', DOMOS_CORE_VERSION, $domos->urlResolver->pluginUrl('public/js/estate.js')),
			'cssUrl' => add_query_arg('ver', DOMOS_CORE_VERSION, $domos->urlResolver->pluginUrl('public/css/portfolio.css')),
			'primaryChannels' => self::formatPrimaryChannels($primaryShades),
			'onPrimaryChannels' => self::getTextChannelsOn($primaryShades['600'] ?? DOMOS::DEFAULT_PRIMARY_SHADES['600']),
			'fontFamilies' => $domos->getFontFamilyString(),
			'usageIcons' => self::renderUsageIcons(),
		])->render();
	}

	/**
	 * The link to an exposé page of this website, with SLUG_PLACEHOLDER for the estate: /objekte/{slug}/
	 * with pretty permalinks, ?domos_estate={slug} without.
	 *
	 * A list in another language than the frontend language links to the exposé in its language with
	 * DOMOS::EXPOSE_LANGUAGE_PARAMETER, when this website syncs that language (the exposé honours no other).
	 */
	public static function getEstateUrlTemplate(?string $language = null): string
	{
		$domos = DOMOS::instance();

		$url = get_option('permalink_structure')
			? home_url(user_trailingslashit(EstatePost::REWRITE_SLUG . '/' . self::SLUG_PLACEHOLDER))
			: add_query_arg(EstatePost::POST_TYPE, self::SLUG_PLACEHOLDER, home_url('/'));

		if (
			$language !== null
			&& $language !== $domos->getFrontendLanguage()
			&& in_array($language, $domos->getSyncedLanguages(), true)
		) {
			return add_query_arg(DOMOS::EXPOSE_LANGUAGE_PARAMETER, $language, $url);
		}

		return $url;
	}

	/**
	 * Every shade of the website's primary color as RGB channels ("30 93 179"), for the list's brand colors.
	 * A shade the theme left out or set to something that is no hex color keeps the plugin's default shade.
	 *
	 * @param array<string, string> $shades The shades of domos_primary_shades.
	 * @return array<string, string>
	 */
	public static function formatPrimaryChannels(array $shades): array
	{
		$channels = [];

		foreach (DOMOS::DEFAULT_PRIMARY_SHADES as $shade => $default) {
			$rgb = self::parseRgb((string) ($shades[$shade] ?? '')) ?? self::parseRgb($default);
			$channels[$shade] = implode(' ', $rgb ?? [0, 0, 0]);
		}

		return $channels;
	}

	/**
	 * The text color with the higher contrast on the background (WCAG 2) as RGB channels: white or near-black.
	 * A background that is no hex color gets white text, like the default primary color.
	 */
	public static function getTextChannelsOn(string $background): string
	{
		$rgb = self::parseRgb($background);

		if ($rgb === null) {
			return self::LIGHT_TEXT_CHANNELS;
		}

		[$red, $green, $blue] = array_map(function (int $channel): float {
			$value = $channel / 255;

			return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
		}, $rgb);

		$luminance = 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
		$contrastWithLightText = (self::LIGHT_TEXT_LUMINANCE + 0.05) / ($luminance + 0.05);
		$contrastWithDarkText = ($luminance + 0.05) / (self::DARK_TEXT_LUMINANCE + 0.05);

		return $contrastWithDarkText > $contrastWithLightText ? self::DARK_TEXT_CHANNELS : self::LIGHT_TEXT_CHANNELS;
	}

	/**
	 * The SVG of every usage icon by usage id, plus "default" for usages without an icon of their own
	 * (e.g. a usage the tenant added in immocore).
	 *
	 * @return array<string, string>
	 */
	public static function renderUsageIcons(): array
	{
		$icons = [];

		foreach (glob(DOMOS_CORE_ROOT . '/resources/views/' . self::USAGE_ICON_FOLDER . '/*.blade.php') ?: [] as $file) {
			$usage = basename($file, '.blade.php');
			$icons[$usage] = self::renderIcon(str_replace('/', '.', self::USAGE_ICON_FOLDER) . '.' . $usage);
		}

		$icons['default'] = self::renderIcon('components.icons.portfolio.no-estates');

		return $icons;
	}

	protected static function renderIcon(string $view): string
	{
		return trim(view($view, ['attributes' => new ComponentAttributeBag(['class' => 'h-full w-full'])])->render());
	}

	/**
	 * @return array{0: int, 1: int, 2: int}|null
	 */
	protected static function parseRgb(string $color): ?array
	{
		try {
			[$red, $green, $blue] = (new Hex($color))->toRgb()->rgbValues();

			return [(int) round((float) $red), (int) round((float) $green), (int) round((float) $blue)];
		} catch (Throwable) {
			return null;
		}
	}
}
