<?php

namespace Domos\Core;

use Domos\Core\Support\ColorShades;
use Domos\Core\Sync\DomosClient;
use Domos\Core\Sync\SyncManager;
use Domos\Core\Sync\SyncQueue;

class DOMOS
{
	/** The plugin's primary color while immocore's brand colors are unknown and no own color is chosen */
	public const DEFAULT_PRIMARY_SHADES = [
		'50' => '#f4f7fb',
		'100' => '#e9eff7',
		'200' => '#c7d7ec',
		'300' => '#a5bee1',
		'400' => '#628eca',
		'500' => '#1e5db3',
		'600' => '#1b54a1',
		'700' => '#174686',
		'800' => '#12386b',
		'900' => '#0f2e58',
		'950' => '#091c36',
	];

	/**
	 * Query parameter of an exposé link that picks the exposé's language. Prefixed, because WPML and Polylang
	 * use "lang" themselves.
	 */
	public const EXPOSE_LANGUAGE_PARAMETER = 'domos_language';

    protected ?string $url;

	public DomosClient $api;
    public SyncManager $sync;
    public SyncQueue $queue;
    public URLResolver $urlResolver;
	public Options $options;

    public function __construct()
    {
		$this->options = new Options();
        $this->urlResolver = new URLResolver();
		$this->queue = new SyncQueue();
		$this->sync = new SyncManager($this->queue);
		$this->api = new DomosClient($this->url());
    }

    public function url(): ?string
    {
        if (!isset($this->url)) {
            $this->url = $this->options->url->get();
        }

        return $this->url;
    }

	/**
	 * @return string
	 */
	public function getFrontendLanguage(): string
	{
		$language = $this->options->default_language->get();

		return apply_filters('domos_frontend_language', $language);
	}

	/**
	 * The language of an exposé page: the language in the query parameter EXPOSE_LANGUAGE_PARAMETER when this
	 * website syncs that language (a link from [domos-portfolio language="en"] carries it), otherwise the
	 * frontend language.
	 */
	public function getExposeLanguage(): string
	{
		$requested = $_GET[self::EXPOSE_LANGUAGE_PARAMETER] ?? null;

		if (is_string($requested) && in_array($requested, $this->getSyncedLanguages(), true)) {
			return $requested;
		}

		return $this->getFrontendLanguage();
	}

	/**
	 * The languages whose estate data this website syncs: the default language and the additional ones.
	 *
	 * @return string[]
	 */
	public function getSyncedLanguages(): array
	{
		return array_values(array_unique([
			$this->options->default_language->get(),
			...$this->options->languages->get(),
		]));
	}

	/**
	 * @return bool
	 */
	public function shouldFallbackToDefaultLanguageExpose(): bool
	{
		return apply_filters('domos_should_fallback_to_default_language_expose', true);
	}

	/**
	 * @return array<'50'|'100'|'200'|'300'|'400'|'500'|'600'|'700'|'800'|'900'|'950', string>
	 */
	public function getPrimaryShades(): array
	{
		// Apply wordpress filter to allow overriding the colors
		$colors = apply_filters('domos_primary_shades', $this->getChosenShades());

		return $colors;
	}

	/**
	 * The shades of the color chosen in the settings (ColorOption): immocore's primary or secondary brand
	 * color, or the website owner's own color. Falls back to immocore's primary color, and to
	 * DEFAULT_PRIMARY_SHADES while immocore's brand colors are not loaded yet.
	 *
	 * @return array<string, string>
	 */
	public function getChosenShades(): array
	{
		$branding = $this->options->branding->get();
		$primary = ColorShades::isComplete($branding['primary'] ?? null) ? $branding['primary'] : self::DEFAULT_PRIMARY_SHADES;
		$customColor = $this->options->custom_color->get();

		return match (ColorChoice::tryFrom((string) $this->options->color->get())) {
			ColorChoice::Secondary => ColorShades::isComplete($branding['secondary'] ?? null) ? $branding['secondary'] : $primary,
			ColorChoice::Custom => ColorShades::isHex($customColor) ? ColorShades::fromHex($customColor) : $primary,
			default => $primary,
		};
	}

	/**
	 * The color for immocore's embedded map, so its markers and buttons match the list: empty for immocore's
	 * primary color (the map's own), "secondary" for immocore's secondary color, otherwise shade 500 as a hex
	 * color, from which immocore derives the other shades. A theme's domos_primary_shades counts, too.
	 */
	public function getMapColor(): string
	{
		$shades = $this->getPrimaryShades();
		$branding = $this->options->branding->get();

		if (ColorShades::isSame($shades, $branding['primary'] ?? null)) {
			return '';
		}

		if (ColorShades::isSame($shades, $branding['secondary'] ?? null)) {
			return 'secondary';
		}

		return ColorShades::isHex($shades['500'] ?? null) ? strtolower($shades['500']) : '';
	}

	/**
	 * Stores immocore's brand colors from an answer of its WhoAmI API (DomosClient::whoami()). An answer
	 * without complete colors, e.g. from an immocore before they were added, keeps the stored ones.
	 *
	 * @param array<string, mixed> $whoami
	 */
	public function storeBranding(array $whoami): void
	{
		$primary = $whoami['branding']['primary'] ?? null;
		$secondary = $whoami['branding']['secondary'] ?? null;

		if (! ColorShades::isComplete($primary) || ! ColorShades::isComplete($secondary)) {
			return;
		}

		$this->options->branding->set([
			'primary' => ColorShades::normalize($primary),
			'secondary' => ColorShades::normalize($secondary),
		]);
	}

	/**
	 * @return array<'50'|'100'|'200'|'300'|'400'|'500'|'600'|'700'|'800'|'900'|'950', string>
	 */
	public function getGrayShades(): array
	{
		$colors = [
			'50' => '#fafafa',
			'100' => '#f5f5f5',
			'200' => '#e5e5e5',
			'300' => '#d4d4d4',
			'400' => '#a3a3a3',
			'500' => '#737373',
			'600' => '#525252',
			'700' => '#404040',
			'800' => '#262626',
			'900' => '#171717',
			'950' => '#0a0a0a',
		];

		// Apply wordpress filter to allow overriding the colors
		$colors = apply_filters('domos_gray_shades', $colors);

		return $colors;
	}

	public function isUsingDarkMode(): bool
	{
		return apply_filters('domos_is_using_dark_mode', false);
	}

	public function getPrivacyPolicyUrl(): string
	{
		return apply_filters('domos_privacy_policy_url', '/datenschutz');
	}

	public function getDefaultNavbarHeight(): string
	{
		return apply_filters('domos_default_navbar_height', '80px');
	}

	public function getFontFamilyString(): string
	{
		$defaultFonts = ['sans-serif'];

		// Legacy client support
		if (get_site_url('') === 'https://adler-investment.de' || get_site_url('') === 'https://www.adler-investment.de') {
			$defaultFonts = ['Titillium Web', 'sans-serif'];
		}

		$families = apply_filters('domos_font_families', $defaultFonts);
		$families = array_map(function($family) {
			if (in_array($family, ['system-ui', 'sans-serif', 'serif', 'monospace'])) {
				return $family;
			}

			return "'$family'";
		}, $families);

		return implode(', ', $families);
	}

	/**
	 * @return array<'color1'|'color2', string>
	 */
	public function getLottieColors(): array
	{
		$primaryShades = $this->getPrimaryShades();
		$lottieColors = [
			'color1' => $primaryShades['900'],
			'color2' => $primaryShades['500'],
		];

		// Apply wordpress filter to allow overriding the colors
		return apply_filters('domos_lottie_colors', $lottieColors);
	}

	public function isLightboxEnabled(): bool
	{
		$enabled = false;

		return apply_filters('domos_lightbox_enabled', $enabled);
	}

	public function showSloganUnderSearchResults(): bool
	{
		return apply_filters('domos_show_slogan_in_search', false);
	}

	/**
	 * Should previously trashed posts get reactivated if they are synced and available again?
	 */
	public function shouldReuseTrashedPosts(): bool
	{
		return apply_filters('domos_reuse_trashed_posts', true);
	}

    public static self $instance;

    public static function instance(): self
    {
        if (!isset(self::$instance)) {
            self::$instance = new self;
        }

        return self::$instance;
    }
}
