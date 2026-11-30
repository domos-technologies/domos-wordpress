<?php

namespace Domos\Core\Options;

use Domos\Core\Support\ColorShades;

/**
 * The brand colors of the immocore tenant, as immocore's WhoAmI API reports them: every shade of the
 * primary and the secondary color. Stored when the API settings are saved and when a sync starts, so a
 * page view never asks immocore for them.
 *
 * @extends Option<array{primary: array<string, string>, secondary: array<string, string>}|null>
 */
class BrandingOption extends Option
{
	protected const OPTION = 'domos_branding';

	/**
	 * @param mixed $value
	 */
	protected function validate($value): bool
	{
		return is_array($value)
			&& ColorShades::isComplete($value['primary'] ?? null)
			&& ColorShades::isComplete($value['secondary'] ?? null);
	}
}
