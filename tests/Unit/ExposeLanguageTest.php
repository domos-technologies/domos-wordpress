<?php

declare(strict_types=1);

namespace Domos\Core\Tests\Unit;

use Domos\Core\DOMOS;
use Domos\Core\Tests\Support\Fixtures;
use Domos\Core\Tests\Support\WpState;
use PHPUnit\Framework\TestCase;

/**
 * An exposé page shows the language in its query parameter domos_language, which [domos-portfolio] adds to
 * its links in another language, but only for a language this website syncs. Anything else keeps the
 * frontend language.
 */
final class ExposeLanguageTest extends TestCase
{
	protected function setUp(): void
	{
		WpState::reset();
		WpState::instance()->options['immocore_default_language'] = 'de';
		WpState::instance()->options['immocore_languages'] = ['en'];

		Fixtures::bootDomos();
	}

	protected function tearDown(): void
	{
		unset($_GET[DOMOS::EXPOSE_LANGUAGE_PARAMETER]);
	}

	public function test_without_the_parameter_the_expose_has_the_frontend_language(): void
	{
		self::assertSame('de', DOMOS::instance()->getExposeLanguage());
	}

	public function test_the_parameter_picks_a_synced_language(): void
	{
		$_GET[DOMOS::EXPOSE_LANGUAGE_PARAMETER] = 'en';

		self::assertSame('en', DOMOS::instance()->getExposeLanguage());
	}

	/**
	 * @dataProvider ignoredParameters
	 */
	public function test_the_parameter_is_ignored_unless_it_names_a_synced_language(mixed $parameter): void
	{
		$_GET[DOMOS::EXPOSE_LANGUAGE_PARAMETER] = $parameter;

		self::assertSame('de', DOMOS::instance()->getExposeLanguage());
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function ignoredParameters(): array
	{
		return [
			'language that is not synced' => ['fr'],
			'empty' => [''],
			'array' => [['en']],
			'markup' => ['"><script>'],
		];
	}
}
