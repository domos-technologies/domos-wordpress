<?php

declare(strict_types=1);

namespace Domos\Core\Tests\Unit;

use Domos\Core\DOMOS;
use Domos\Core\Support\ColorShades;
use Domos\Core\Tests\Support\Fixtures;
use Domos\Core\Tests\Support\WpState;
use PHPUnit\Framework\TestCase;

/**
 * The color of the lists and exposé pages comes from the settings (tab "Darstellung"): immocore's primary or
 * secondary brand color, which the plugin stores from immocore's WhoAmI API, or an own color. A theme can still
 * change it with the filter domos_primary_shades.
 */
final class ColorChoiceTest extends TestCase
{
	private const GREEN = [
		'50' => '#f0fdf4', '100' => '#dcfce7', '200' => '#bbf7d0', '300' => '#86efac', '400' => '#4ade80', '500' => '#22c55e',
		'600' => '#16a34a', '700' => '#15803d', '800' => '#166534', '900' => '#14532d', '950' => '#052e16',
	];

	private const AMBER = [
		'50' => '#fffbeb', '100' => '#fef3c7', '200' => '#fde68a', '300' => '#fcd34d', '400' => '#fbbf24', '500' => '#f59e0b',
		'600' => '#d97706', '700' => '#b45309', '800' => '#92400e', '900' => '#78350f', '950' => '#451a03',
	];

	protected function setUp(): void
	{
		WpState::reset();
		Fixtures::bootDomos();
	}

	private function storeBranding(): void
	{
		WpState::instance()->options['domos_branding'] = ['primary' => self::GREEN, 'secondary' => self::AMBER];
	}

	private function choose(string $color, ?string $customColor = null): void
	{
		WpState::instance()->options['domos_color'] = $color;

		if ($customColor !== null) {
			WpState::instance()->options['domos_custom_color'] = $customColor;
		}
	}

	public function test_it_uses_the_primary_brand_color_of_immocore_by_default(): void
	{
		$this->storeBranding();

		self::assertSame(self::GREEN, DOMOS::instance()->getPrimaryShades());
	}

	public function test_it_uses_the_secondary_brand_color_when_chosen(): void
	{
		$this->storeBranding();
		$this->choose('secondary');

		self::assertSame(self::AMBER, DOMOS::instance()->getPrimaryShades());
	}

	public function test_it_derives_every_shade_of_an_own_color(): void
	{
		$this->choose('custom', '#2e7d32');

		$shades = DOMOS::instance()->getPrimaryShades();

		self::assertSame('#2e7d32', $shades['500']);
		self::assertSame(ColorShades::fromHex('#2e7d32'), $shades);
	}

	public function test_it_keeps_the_blue_of_the_plugin_until_the_brand_colors_are_loaded(): void
	{
		self::assertSame(DOMOS::DEFAULT_PRIMARY_SHADES, DOMOS::instance()->getPrimaryShades());

		$this->choose('secondary');

		self::assertSame(DOMOS::DEFAULT_PRIMARY_SHADES, DOMOS::instance()->getPrimaryShades());
	}

	public function test_an_own_color_without_a_valid_hex_value_falls_back_to_the_primary_brand_color(): void
	{
		$this->storeBranding();
		$this->choose('custom', 'green');

		self::assertSame(self::GREEN, DOMOS::instance()->getPrimaryShades());
	}

	public function test_an_unknown_choice_falls_back_to_the_primary_brand_color(): void
	{
		$this->storeBranding();
		$this->choose('purple');

		self::assertSame(self::GREEN, DOMOS::instance()->getPrimaryShades());
	}

	public function test_a_theme_filter_still_changes_the_chosen_color(): void
	{
		$this->storeBranding();
		WpState::instance()->filters['domos_primary_shades'][] = fn (array $shades) => array_replace($shades, ['600' => '#ff0000']);

		self::assertSame('#ff0000', DOMOS::instance()->getPrimaryShades()['600']);
		self::assertSame(self::GREEN['500'], DOMOS::instance()->getPrimaryShades()['500']);
	}

	public function test_the_lottie_icons_follow_the_chosen_color(): void
	{
		$this->choose('custom', '#2e7d32');
		$shades = ColorShades::fromHex('#2e7d32');

		self::assertSame(['color1' => $shades['900'], 'color2' => $shades['500']], DOMOS::instance()->getLottieColors());
	}

	public function test_the_map_keeps_its_own_color_for_the_primary_brand_color(): void
	{
		$this->storeBranding();

		self::assertSame('', DOMOS::instance()->getMapColor());
	}

	public function test_the_map_gets_the_secondary_brand_color_by_name(): void
	{
		$this->storeBranding();
		$this->choose('secondary');

		self::assertSame('secondary', DOMOS::instance()->getMapColor());
	}

	public function test_the_map_gets_an_own_color_as_hex(): void
	{
		$this->storeBranding();
		$this->choose('custom', '#2E7D32');

		self::assertSame('#2e7d32', DOMOS::instance()->getMapColor());
	}

	public function test_the_map_gets_the_blue_of_the_plugin_and_colors_of_a_theme_as_hex(): void
	{
		self::assertSame(DOMOS::DEFAULT_PRIMARY_SHADES['500'], DOMOS::instance()->getMapColor());

		$this->storeBranding();
		WpState::instance()->filters['domos_primary_shades'][] = fn (array $shades) => array_replace($shades, ['500' => '#FF0000']);

		self::assertSame('#ff0000', DOMOS::instance()->getMapColor());
	}

	public function test_the_map_keeps_its_own_color_when_a_theme_sets_something_that_is_no_hex_color(): void
	{
		WpState::instance()->filters['domos_primary_shades'][] = fn (array $shades) => array_replace($shades, ['500' => 'green']);

		self::assertSame('', DOMOS::instance()->getMapColor());
	}

	public function test_it_stores_the_brand_colors_from_whoami_in_lower_case(): void
	{
		DOMOS::instance()->storeBranding(['branding' => [
			'primary' => array_map('strtoupper', self::GREEN),
			'secondary' => self::AMBER,
		]]);

		self::assertSame(['primary' => self::GREEN, 'secondary' => self::AMBER], WpState::instance()->options['domos_branding']);
	}

	/**
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function incompleteWhoamiAnswers(): array
	{
		return [
			'immocore without brand colors' => [['customer' => ['name' => 'Kunde']]],
			'missing secondary color' => [['branding' => ['primary' => self::GREEN]]],
			'missing shade' => [['branding' => ['primary' => array_slice(self::GREEN, 0, 10, true), 'secondary' => self::AMBER]]],
			'no hex color' => [['branding' => ['primary' => array_replace(self::GREEN, ['500' => 'green']), 'secondary' => self::AMBER]]],
		];
	}

	/**
	 * @param array<string, mixed> $whoami
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider('incompleteWhoamiAnswers')]
	public function test_an_incomplete_answer_keeps_the_stored_brand_colors(array $whoami): void
	{
		$this->storeBranding();

		DOMOS::instance()->storeBranding($whoami);

		self::assertSame(['primary' => self::GREEN, 'secondary' => self::AMBER], WpState::instance()->options['domos_branding']);
	}

	public function test_the_shades_of_an_own_color_are_the_same_as_immocore_derives_them(): void
	{
		$shades = ColorShades::fromHex('#2e7d32');

		self::assertCount(11, $shades);
		self::assertSame('#f4f8f4', $shades['50']);
		self::assertSame('#2e7d32', $shades['500']);
		self::assertSame('#29702d', $shades['600']);
		self::assertSame('#0d250f', $shades['950']);
	}

	public function test_only_six_digit_hex_colors_count_as_colors(): void
	{
		self::assertTrue(ColorShades::isHex('#2E7D32'));
		self::assertFalse(ColorShades::isHex('#fff'));
		self::assertFalse(ColorShades::isHex('2e7d32'));
		self::assertFalse(ColorShades::isHex('#2e7d32;}'));
		self::assertFalse(ColorShades::isHex(null));
	}

	public function test_shades_are_the_same_color_regardless_of_case_but_only_when_complete(): void
	{
		self::assertTrue(ColorShades::isSame(self::GREEN, array_map('strtoupper', self::GREEN)));
		self::assertFalse(ColorShades::isSame(self::GREEN, self::AMBER));
		self::assertFalse(ColorShades::isSame(self::GREEN, null));
		self::assertFalse(ColorShades::isSame(array_slice(self::GREEN, 0, 10, true), array_slice(self::GREEN, 0, 10, true)));
	}
}
