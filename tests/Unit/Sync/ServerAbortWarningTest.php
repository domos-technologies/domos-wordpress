<?php

declare(strict_types=1);

namespace Domos\Core\Tests\Unit\Sync;

use Domos\Core\Sync\ServerAbortWarning;
use Domos\Core\Tests\Support\WpState;
use PHPUnit\Framework\TestCase;

/**
 * On LiteSpeed the server kills the background worker as soon as the connection
 * that started it closes, and the sync then stops without any error - which is
 * why the admin screen needs to explain it. The worker reports what it saw on its
 * own request, because the admin screen can never see the environment variable:
 * the noabort rule only matches admin-ajax.php and wp-cron.php.
 */
final class ServerAbortWarningTest extends TestCase
{
	private const LITESPEED = ['SERVER_SOFTWARE' => 'LiteSpeed'];

	protected function setUp(): void
	{
		WpState::reset();
	}

	public function test_a_server_that_cannot_abort_workers_is_never_warned_about(): void
	{
		WpState::instance()->options[ServerAbortWarning::OPTION] = ['noabort' => false, 'seen_at' => time()];

		self::assertFalse(ServerAbortWarning::shouldShow(['SERVER_SOFTWARE' => 'nginx/1.25.3']));
		self::assertFalse(ServerAbortWarning::shouldShow(['SERVER_SOFTWARE' => 'Apache/2.4.62']));
	}

	public function test_a_litespeed_server_without_a_worker_observation_warns(): void
	{
		self::assertSame(ServerAbortWarning::STATE_UNKNOWN, ServerAbortWarning::state());
		self::assertTrue(ServerAbortWarning::shouldShow(self::LITESPEED));
	}

	public function test_a_worker_request_without_noabort_marks_the_fix_as_missing(): void
	{
		ServerAbortWarning::observe(self::LITESPEED);

		self::assertSame(ServerAbortWarning::STATE_MISSING, ServerAbortWarning::state());
		self::assertTrue(ServerAbortWarning::shouldShow(self::LITESPEED));
	}

	public function test_a_worker_request_with_noabort_confirms_the_fix(): void
	{
		ServerAbortWarning::observe(self::LITESPEED + ['noabort' => '1']);

		self::assertSame(ServerAbortWarning::STATE_APPLIED, ServerAbortWarning::state());
		self::assertFalse(ServerAbortWarning::shouldShow(self::LITESPEED));
	}

	public function test_the_rewrite_rule_variant_of_noabort_is_recognised_as_well(): void
	{
		// [E=noabort:1] arrives as REDIRECT_noabort, which is what the README tells
		// customers to use.
		ServerAbortWarning::observe(self::LITESPEED + ['REDIRECT_noabort' => '1']);

		self::assertSame(ServerAbortWarning::STATE_APPLIED, ServerAbortWarning::state());
		self::assertFalse(ServerAbortWarning::shouldShow(self::LITESPEED));
	}

	public function test_observing_on_a_server_that_cannot_abort_workers_stores_nothing(): void
	{
		ServerAbortWarning::observe(['SERVER_SOFTWARE' => 'nginx/1.25.3']);

		self::assertArrayNotHasKey(ServerAbortWarning::OPTION, WpState::instance()->options);
		self::assertSame(ServerAbortWarning::STATE_UNKNOWN, ServerAbortWarning::state());
	}

	public function test_a_later_worker_request_corrects_an_earlier_observation(): void
	{
		ServerAbortWarning::observe(self::LITESPEED);

		self::assertSame(ServerAbortWarning::STATE_MISSING, ServerAbortWarning::state());

		ServerAbortWarning::observe(self::LITESPEED + ['noabort' => '1']);

		self::assertSame(ServerAbortWarning::STATE_APPLIED, ServerAbortWarning::state());

		// The rule is removed again: the next worker notices and the warning returns.
		ServerAbortWarning::observe(self::LITESPEED);

		self::assertSame(ServerAbortWarning::STATE_MISSING, ServerAbortWarning::state());
		self::assertTrue(ServerAbortWarning::shouldShow(self::LITESPEED));
	}
}
