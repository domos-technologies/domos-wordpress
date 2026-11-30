<?php

namespace Domos\Core\Support;

/**
 * The eleven shades of a color ('50' … '950') as hex colors, the way the plugin's styles use them.
 */
class ColorShades
{
	/** The shades of a color, from the lightest to the darkest */
	public const SHADES = ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'];

	/**
	 * How far a shade is mixed with white (below 500) or how much of the color stays (500 and above).
	 * The same values as immocore's Shades::color(), so a custom color looks alike in immocore's map.
	 */
	protected const INTENSITIES = [
		'50' => 0.95,
		'100' => 0.9,
		'200' => 0.75,
		'300' => 0.6,
		'400' => 0.3,
		'500' => 1.0,
		'600' => 0.9,
		'700' => 0.75,
		'800' => 0.6,
		'900' => 0.49,
		'950' => 0.3,
	];

	/**
	 * Is the value a hex color with six digits, e.g. "#2e7d32"?
	 */
	public static function isHex(mixed $value): bool
	{
		return is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) === 1;
	}

	/**
	 * Does the value have every shade as a hex color?
	 */
	public static function isComplete(mixed $shades): bool
	{
		if (! is_array($shades)) {
			return false;
		}

		foreach (self::SHADES as $shade) {
			if (! self::isHex($shades[$shade] ?? null)) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Are both complete shades of the same color, regardless of upper or lower case?
	 */
	public static function isSame(mixed $shades, mixed $otherShades): bool
	{
		return self::isComplete($shades)
			&& self::isComplete($otherShades)
			&& self::normalize($shades) === self::normalize($otherShades);
	}

	/**
	 * Every shade of a color, with the color itself as shade 500: lighter shades mix it with white, darker
	 * ones darken it.
	 *
	 * @param string $hex A hex color like "#2e7d32" (see isHex()).
	 * @return array<string, string> Lower-case hex colors by shade.
	 */
	public static function fromHex(string $hex): array
	{
		[$red, $green, $blue] = array_map('hexdec', str_split(substr($hex, 1), 2));
		$shades = [];

		foreach (self::INTENSITIES as $shade => $intensity) {
			$channels = array_map(
				fn (int $channel): int => (int) ((int) $shade < 500
					? (255 - $channel) * $intensity + $channel
					: $channel * $intensity),
				[$red, $green, $blue],
			);

			$shades[(string) $shade] = vsprintf('#%02x%02x%02x', $channels);
		}

		return $shades;
	}

	/**
	 * The shades with lower-case hex colors, only the eleven shades and in their order.
	 *
	 * @param array<string, string> $shades Complete shades (see isComplete()).
	 * @return array<string, string>
	 */
	public static function normalize(array $shades): array
	{
		$normalized = [];

		foreach (self::SHADES as $shade) {
			$normalized[$shade] = strtolower($shades[$shade]);
		}

		return $normalized;
	}
}
