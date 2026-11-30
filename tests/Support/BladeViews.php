<?php

declare(strict_types=1);

namespace Domos\Core\Tests\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\View\Factory as FactoryContract;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\PhpEngine;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;

/**
 * The plugin's Blade views without WordPress: in the plugin Acorn sets them up, here a plain view factory
 * over resources/views with the "adler" namespace and the anonymous components (<x-icons.…>), so a test
 * can render a view through view() like the plugin does.
 */
final class BladeViews
{
	public static function boot(): void
	{
		$container = new Container;
		Container::setInstance($container);

		$files = new Filesystem;
		$compiled = sys_get_temp_dir() . '/domos-core-test-views';
		$files->ensureDirectoryExists($compiled);

		$blade = new BladeCompiler($files, $compiled);

		$resolver = new EngineResolver;
		$resolver->register('blade', fn () => new CompilerEngine($blade, $files));
		$resolver->register('php', fn () => new PhpEngine($files));

		$finder = new FileViewFinder($files, [DOMOS_CORE_ROOT . '/resources/views']);
		$factory = new Factory($resolver, $finder, new Dispatcher($container));
		$factory->setContainer($container);
		$factory->addNamespace('adler', DOMOS_CORE_ROOT . '/resources/views/frontend/adler');

		$container->instance(FactoryContract::class, $factory);
		$container->instance('view', $factory);
		$container->instance('blade.compiler', $blade);
		$container->instance(BladeCompiler::class, $blade);

		// Blade asks the application for its namespace to look for class components first, as Acorn's does
		$container->instance(\Illuminate\Contracts\Foundation\Application::class, new class {
			public function getNamespace(): string
			{
				return 'Domos\\Core\\';
			}
		});

		$blade->anonymousComponentPath(DOMOS_CORE_ROOT . '/resources/views/components');
	}
}
