<?php

declare(strict_types=1);

use Illuminate\Container\Container;

/**
 * The app() helper Acorn's view() calls. In the plugin it comes with Acorn's Laravel helpers, which need
 * WordPress; here it resolves from the container that BladeViews::boot() sets up.
 *
 * This file is only ever loaded by the PHPUnit bootstrap (tests/bootstrap.php).
 */
if (! function_exists('app')) {
	function app(?string $abstract = null, array $parameters = []): mixed
	{
		$container = Container::getInstance();

		return $abstract === null ? $container : $container->make($abstract, $parameters);
	}
}
