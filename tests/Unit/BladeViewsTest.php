<?php

declare(strict_types=1);

namespace Domos\Core\Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Blade views are rendered by WordPress, never by PHPUnit, so a broken directive
 * (an unbalanced `@if`, a malformed echo) reaches customers as a WordPress
 * "critical error" in the admin while the rest of the suite stays green.
 *
 * Compiling every view and linting the generated PHP turns that page-level
 * failure into a test failure.
 */
final class BladeViewsTest extends TestCase
{
	public function test_every_view_compiles_to_valid_php(): void
	{
		$compiler = new BladeCompiler(new Filesystem(), sys_get_temp_dir());
		// Component tags would make the compiler resolve the view factory from
		// the container, which only exists inside WordPress. Directives (the part
		// that breaks a page) compile without it.
		$compiler->withoutComponentTags();

		$views = $this->views();
		$this->assertNotEmpty($views, 'Expected to find Blade views in resources/views.');

		foreach ($views as $view) {
			$compiled = $compiler->compileString((string) file_get_contents($view), $view);

			$lint = tempnam(sys_get_temp_dir(), 'domos-blade-lint');
			file_put_contents($lint, $compiled);

			$output = [];
			$exitCode = 0;
			exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($lint).' 2>&1', $output, $exitCode);
			unlink($lint);

			$this->assertSame(
				0,
				$exitCode,
				$view.' compiles to invalid PHP: '.implode("\n", $output),
			);
		}
	}

	/**
	 * @return list<string>
	 */
	private function views(): array
	{
		$root = __DIR__.'/../../resources/views';
		$files = [];

		foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
			if ($file instanceof SplFileInfo && str_ends_with($file->getFilename(), '.blade.php')) {
				$files[] = $file->getPathname();
			}
		}

		sort($files);

		return $files;
	}
}
