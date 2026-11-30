<?php

declare(strict_types=1);

namespace Domos\Core\Tests\Unit;

use Domos\Core\PortfolioShortcode;
use Domos\Core\Providers\FrontendServiceProvider;
use Domos\Core\Tests\Support\BladeViews;
use Domos\Core\Tests\Support\Fixtures;
use Domos\Core\Tests\Support\WpState;
use PHPUnit\Framework\TestCase;

/**
 * [domos-portfolio] puts immocore's portfolio list on a page, built like [domos-list]: a Blade view of the
 * plugin with an Alpine component. The list needs to know where immocore is, the language and how this
 * website links to its exposés, and it takes the website's colors and fonts like the exposé.
 */
final class PortfolioShortcodeTest extends TestCase
{
	/** The usages immocore knows by default (SpaceType::defaults()), each needs an icon on the tiles */
	private const IMMOCORE_USAGES = [
		'office', 'living', 'production', 'storage', 'retail', 'gastronomy', 'research', 'health', 'open-space',
		'outdoor-space', 'infrastructure', 'shared', 'ancillary', 'hotel', 'education', 'entertainment', 'sports',
		'data-center', 'coworking', 'parking', 'mezzanine', 'wholesale', 'care', 'terrace',
	];

	protected function setUp(): void
	{
		WpState::reset();
		WpState::instance()->options['domos_url'] = 'https://kunde.immocore.app/';
		WpState::instance()->options['immocore_default_language'] = 'de';
		WpState::instance()->options['permalink_structure'] = '/%postname%/';

		Fixtures::bootDomos();
		BladeViews::boot();
	}

	public function test_the_shortcode_is_registered_next_to_the_old_list(): void
	{
		(new FrontendServiceProvider)->register();

		self::assertArrayHasKey('domos-portfolio', WpState::instance()->shortcodes);
		self::assertArrayHasKey('domos-list', WpState::instance()->shortcodes);
	}

	public function test_it_renders_the_alpine_list_with_the_immocore_address_and_language(): void
	{
		$html = PortfolioShortcode::render();

		self::assertStringContainsString('x-data="domosPortfolio"', $html);
		self::assertStringContainsString('data-immocore-url="https://kunde.immocore.app"', $html);
		self::assertStringContainsString('data-language="de"', $html);
	}

	public function test_it_loads_the_plugins_own_script_and_styles_and_nothing_from_immocore(): void
	{
		$html = PortfolioShortcode::render();

		self::assertStringContainsString('<script src="https://example.test/wp-content/plugins/domos-core/public/js/estate.js?ver=' . DOMOS_CORE_VERSION . '" defer type="module"></script>', $html);
		self::assertStringContainsString('<link rel="stylesheet" href="https://example.test/wp-content/plugins/domos-core/public/css/portfolio.css?ver=' . DOMOS_CORE_VERSION . '" />', $html);
		self::assertDoesNotMatchRegularExpression('/<(script|link)[^>]+kunde\.immocore\.app/', $html);
	}

	public function test_the_list_renders_into_a_shadow_root_like_the_expose(): void
	{
		$html = PortfolioShortcode::render();

		self::assertMatchesRegularExpression('/<div class="domos-portfolio">\s*<template shadowrootmode="open">/', $html);
		self::assertLessThan(strpos($html, 'x-data="domosPortfolio"'), strpos($html, 'shadowrootmode="open"'));
	}

	public function test_a_focused_field_does_not_give_the_whole_list_the_focus_outline_of_the_theme(): void
	{
		$html = PortfolioShortcode::render();

		self::assertMatchesRegularExpression('/:host \{[^}]*outline: none !important;[^}]*\}/', $html);
	}

	public function test_it_links_to_the_exposé_pages_of_this_website(): void
	{
		self::assertStringContainsString('data-estate-url="https://example.com/objekte/{slug}/"', PortfolioShortcode::render());
	}

	public function test_without_pretty_permalinks_it_links_with_the_query(): void
	{
		WpState::instance()->options['permalink_structure'] = '';

		self::assertSame('https://example.com/?domos_estate={slug}', PortfolioShortcode::getEstateUrlTemplate());
	}

	public function test_the_language_attribute_overrides_the_frontend_language(): void
	{
		self::assertStringContainsString('data-language="en"', PortfolioShortcode::render(['language' => 'en']));
	}

	public function test_a_list_in_a_synced_other_language_links_to_the_expose_in_that_language(): void
	{
		WpState::instance()->options['immocore_languages'] = ['en'];

		self::assertStringContainsString(
			'data-estate-url="https://example.com/objekte/{slug}/?domos_language=en"',
			PortfolioShortcode::render(['language' => 'en']),
		);
	}

	public function test_without_pretty_permalinks_the_expose_language_follows_the_estate_query(): void
	{
		WpState::instance()->options['immocore_languages'] = ['en'];
		WpState::instance()->options['permalink_structure'] = '';

		self::assertSame(
			'https://example.com/?domos_estate={slug}&domos_language=en',
			PortfolioShortcode::getEstateUrlTemplate('en'),
		);
	}

	public function test_the_expose_link_has_no_language_for_the_frontend_language_or_a_language_that_is_not_synced(): void
	{
		WpState::instance()->options['immocore_languages'] = ['en'];

		self::assertSame('https://example.com/objekte/{slug}/', PortfolioShortcode::getEstateUrlTemplate('de'));
		self::assertSame('https://example.com/objekte/{slug}/', PortfolioShortcode::getEstateUrlTemplate('fr'));
	}

	public function test_a_theme_can_change_the_language_through_the_documented_filter(): void
	{
		WpState::instance()->filters['domos_frontend_language'][] = fn () => 'fr';

		self::assertStringContainsString('data-language="fr"', PortfolioShortcode::render(''));
	}

	public function test_attribute_values_are_escaped(): void
	{
		$html = PortfolioShortcode::render(['language' => '"><script>']);

		self::assertStringContainsString('data-language="&quot;&gt;&lt;script&gt;"', $html);
		self::assertStringNotContainsString('"><script>', $html);
	}

	/**
	 * Block themes run wptexturize over the whole finished page, shortcode output included. It finds the end of
	 * a tag at the first ">", so a ">" inside an attribute (an Alpine expression like "count > 0", a Tailwind
	 * class like "[&>svg]:h-full") makes it treat the rest of the tag as text and turn its quotes into curly
	 * quotes, which breaks the markup and the Alpine expressions.
	 */
	public function test_no_attribute_holds_an_angle_bracket_so_block_themes_leave_the_markup_intact(): void
	{
		$html = PortfolioShortcode::render();

		preg_match_all('/\s([\w:.@-]+)=("[^"]*"|\'[^\']*\')/', $html, $attributes, PREG_SET_ORDER);

		self::assertNotEmpty($attributes);

		$withAngleBrackets = array_values(array_filter(
			$attributes,
			fn (array $attribute): bool => strpbrk($attribute[2], '<>') !== false,
		));

		self::assertSame([], array_map(fn (array $attribute): string => $attribute[0], $withAngleBrackets));
	}

	public function test_the_list_uses_the_primary_colors_of_the_website_as_rgb_channels(): void
	{
		WpState::instance()->filters['domos_primary_shades'][] = fn (array $shades) => array_replace($shades, ['600' => '#ff0000', '50' => '#00ff00']);

		$html = PortfolioShortcode::render();

		self::assertStringContainsString('--domos-portfolio-primary-600: 255 0 0;', $html);
		self::assertStringContainsString('--domos-portfolio-primary-50: 0 255 0;', $html);
		self::assertStringContainsString('--domos-portfolio-primary-500: 30 93 179;', $html);
	}

	public function test_buttons_get_white_text_on_a_dark_primary_color(): void
	{
		self::assertStringContainsString('--domos-portfolio-on-primary: 255 255 255;', PortfolioShortcode::render());
	}

	public function test_buttons_get_dark_text_on_a_light_primary_color(): void
	{
		WpState::instance()->filters['domos_primary_shades'][] = fn (array $shades) => array_replace($shades, ['600' => '#ffd60a']);

		self::assertStringContainsString('--domos-portfolio-on-primary: ' . PortfolioShortcode::DARK_TEXT_CHANNELS . ';', PortfolioShortcode::render());
	}

	public function test_a_shade_that_is_no_hex_color_or_is_missing_keeps_the_default_shade(): void
	{
		$channels = PortfolioShortcode::formatPrimaryChannels(['600' => 'blue-ish', '50' => '']);

		self::assertSame('27 84 161', $channels['600']);
		self::assertSame('244 247 251', $channels['50']);
		self::assertSame('30 93 179', $channels['500']);
		self::assertCount(11, $channels);
		self::assertSame(PortfolioShortcode::LIGHT_TEXT_CHANNELS, PortfolioShortcode::getTextChannelsOn('not a color'));
	}

	public function test_short_hex_colors_are_understood(): void
	{
		self::assertSame('255 255 255', PortfolioShortcode::formatPrimaryChannels(['600' => '#fff'])['600']);
		self::assertSame(PortfolioShortcode::DARK_TEXT_CHANNELS, PortfolioShortcode::getTextChannelsOn('#fff'));
	}

	/**
	 * Mid-light colors like orange read better with dark text: white on #ff9900 has a contrast of about 2:1,
	 * near-black about 10:1.
	 */
	public function test_buttons_get_the_text_color_with_the_higher_contrast(): void
	{
		self::assertSame(PortfolioShortcode::DARK_TEXT_CHANNELS, PortfolioShortcode::getTextChannelsOn('#ff9900'));
		self::assertSame(PortfolioShortcode::DARK_TEXT_CHANNELS, PortfolioShortcode::getTextChannelsOn('#22c55e'));
		self::assertSame(PortfolioShortcode::LIGHT_TEXT_CHANNELS, PortfolioShortcode::getTextChannelsOn('#1b54a1'));
		self::assertSame(PortfolioShortcode::LIGHT_TEXT_CHANNELS, PortfolioShortcode::getTextChannelsOn('#dc2626'));
	}

	public function test_the_list_uses_the_font_families_of_the_website(): void
	{
		WpState::instance()->filters['domos_font_families'][] = fn () => ['Roboto Slab', 'serif'];

		self::assertStringContainsString("font-family: 'Roboto Slab', serif;", PortfolioShortcode::render());
	}

	public function test_every_usage_of_immocore_has_an_icon_and_unknown_usages_get_the_default(): void
	{
		$icons = PortfolioShortcode::renderUsageIcons();

		foreach (self::IMMOCORE_USAGES as $usage) {
			self::assertArrayHasKey($usage, $icons, "Missing icon for the usage \"{$usage}\"");
			self::assertStringStartsWith('<svg', $icons[$usage]);
			self::assertStringContainsString('class="h-full w-full"', $icons[$usage]);
		}

		self::assertArrayHasKey('default', $icons);
		self::assertStringStartsWith('<svg', $icons['default']);
	}

	public function test_the_usage_icons_are_printed_as_json_that_cannot_end_its_script_tag(): void
	{
		$html = PortfolioShortcode::render();

		self::assertSame(1, preg_match('/<script type="application\/json" x-ref="usageIcons">(.*?)<\/script>/s', $html, $match));
		self::assertStringNotContainsString('<', $match[1]);

		$icons = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);

		self::assertSame(PortfolioShortcode::renderUsageIcons(), $icons);
	}

	public function test_the_escape_hatch_prints_custom_styles_inside_the_shadow_root_after_the_lists_own(): void
	{
		add_action('domos_portfolio_escape_hatch', function (): void {
			echo '<style>.immocore-portfolio-tile { border-radius: 0; }</style>';
		});

		$html = PortfolioShortcode::render();
		$custom = strpos($html, '.immocore-portfolio-tile { border-radius: 0; }');

		self::assertNotFalse($custom);
		self::assertGreaterThan(strpos($html, 'shadowrootmode="open"'), $custom);
		self::assertGreaterThan(strpos($html, '</style>'), $custom);
		self::assertLessThan(strpos($html, '</template>'), $custom);
	}

	/**
	 * The documented names for custom styles, as classes for the escape hatch and as parts for ::part() in
	 * the theme's CSS; renaming or dropping one breaks the styles of customers.
	 */
	public function test_the_documented_stable_names_are_in_the_markup_as_classes_and_parts(): void
	{
		$html = PortfolioShortcode::render();

		foreach ([
			'immocore-portfolio', 'immocore-portfolio-toolbar', 'immocore-portfolio-field', 'immocore-portfolio-button',
			'immocore-portfolio-button-secondary', 'immocore-portfolio-heading', 'immocore-portfolio-count',
			'immocore-portfolio-map', 'immocore-portfolio-tile', 'immocore-portfolio-tile-image',
			'immocore-portfolio-tile-city', 'immocore-portfolio-tile-title', 'immocore-portfolio-tile-facts',
			'immocore-portfolio-badge',
		] as $class) {
			self::assertMatchesRegularExpression('/class="([^"]* )?' . preg_quote($class, '/') . '( [^"]*)?"/', $html, $class);
			self::assertStringContainsString('part="' . $class . '"', $html, $class);
		}
	}

	public function test_it_prints_nothing_without_the_immocore_address(): void
	{
		WpState::reset();
		WpState::instance()->options['immocore_default_language'] = 'de';
		Fixtures::bootDomos();

		self::assertSame('', PortfolioShortcode::render());
	}
}
