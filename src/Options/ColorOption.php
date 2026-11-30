<?php

namespace Domos\Core\Options;

use Domos\Core\ColorChoice;

/**
 * Which color the lists and exposé pages use, a value of ColorChoice. Defaults to immocore's primary color.
 *
 * @extends Option<string>
 */
class ColorOption extends Option
{
	protected const OPTION = 'domos_color';

	protected $default = 'primary';

	/**
	 * @param string $value
	 */
	protected function validate($value): bool
	{
		return is_string($value) && ColorChoice::tryFrom($value) !== null;
	}
}
