<?php

namespace Domos\Core\Options;

use Domos\Core\Support\ColorShades;

/**
 * The website owner's own color as a hex color like "#2e7d32", used when ColorOption is "custom".
 *
 * @extends Option<string|null>
 */
class CustomColorOption extends Option
{
	protected const OPTION = 'domos_custom_color';

	/**
	 * @param string $value
	 */
	protected function validate($value): bool
	{
		return is_string($value) && ColorShades::isHex($value);
	}
}
