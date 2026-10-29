<?php

namespace Domos\Core\Sync;

/**
 * Detects whether this server aborts background workers, and remembers what the
 * last worker request saw.
 *
 * LiteSpeed (LSWS/LSAPI, e.g. Hostinger) kills an external PHP process as soon as
 * the connection that started it is closed. Background workers are started exactly
 * that way - a non-blocking loopback request to admin-ajax.php - so on such a
 * server the worker is killed a few seconds in and the sync stops with nothing to
 * show for it: no PHP fatal, no failed estate, no new worker call, just a run that
 * never moves again. The documented remedy is LiteSpeed's `noabort` environment
 * variable, which has to be set for admin-ajax.php (the workers) and wp-cron.php
 * (the healthcheck).
 *
 * The admin screen cannot see that variable directly: the rule only matches the
 * worker and cron requests, never a normal admin page view. So the worker reports
 * what it saw and this class stores it, which is also how the notice disappears
 * again once the fix is in place.
 *
 * See README.md, section "LiteSpeed-Server beenden Hintergrundprozesse", for the
 * customer-facing explanation and the .htaccess snippet.
 */
class ServerAbortWarning
{
	/** Observation of the worker request environment, written by the worker itself. */
	public const OPTION = 'immocore_worker_abort_env';

	/** A worker request saw `noabort`: the fix is in place. */
	public const STATE_APPLIED = 'applied';

	/** A worker request ran without `noabort`: this server will kill the workers. */
	public const STATE_MISSING = 'missing';

	/** No worker request has been observed yet. */
	public const STATE_UNKNOWN = 'unknown';

	/** Customer-facing explanation and fix, linked from the admin notice. */
	public const README_URL = DOMOS_CORE_REPO_URL.'/blob/main/README.md#litespeed-server-beenden-hintergrundprozesse';

	/**
	 * What the last worker request saw.
	 *
	 * @return string  STATE_APPLIED, STATE_MISSING, or STATE_UNKNOWN when no worker
	 *                 request has reported yet.
	 */
	public static function state(): string
	{
		$observation = get_option(self::OPTION);

		if (!is_array($observation) || !array_key_exists('noabort', $observation)) {
			return self::STATE_UNKNOWN;
		}

		return $observation['noabort'] ? self::STATE_APPLIED : self::STATE_MISSING;
	}

	/**
	 * Should the admin screen warn about this? Only on a server that actually
	 * aborts workers, and only until a worker request confirms the fix.
	 *
	 * @param  array<string, mixed>|null  $server  Request environment; defaults to $_SERVER.
	 */
	public static function shouldShow(?array $server = null): bool
	{
		$server ??= $_SERVER;

		if (!self::isLiteSpeed($server)) {
			return false;
		}

		return self::state() !== self::STATE_APPLIED;
	}

	/**
	 * Record what a worker request saw. Called from SyncQueue::maybe_handle(), so
	 * this runs on the one request where the environment variable is visible.
	 *
	 * @param  array<string, mixed>  $server  Request environment of the worker.
	 */
	public static function observe(array $server): void
	{
		// Only a server that can abort workers tells us anything worth storing.
		if (!self::isLiteSpeed($server)) {
			return;
		}

		update_option(self::OPTION, [
			'noabort' => self::hasNoabort($server),
			'server_software' => (string) ($server['SERVER_SOFTWARE'] ?? ''),
			'seen_at' => time(),
		], false);
	}

	/**
	 * lsphp reports "litespeed" as its SAPI name, which is the reliable signal;
	 * the header covers setups where PHP runs behind a proxy.
	 *
	 * @param  array<string, mixed>  $server
	 */
	protected static function isLiteSpeed(array $server): bool
	{
		return PHP_SAPI === 'litespeed'
			|| str_contains((string) ($server['SERVER_SOFTWARE'] ?? ''), 'LiteSpeed');
	}

	/**
	 * `SetEnv noabort 1` arrives as `noabort`, a rewrite rule with `[E=noabort:1]`
	 * as `REDIRECT_noabort` - and the rewrite rule is what we tell customers to use.
	 *
	 * @param  array<string, mixed>  $server
	 */
	protected static function hasNoabort(array $server): bool
	{
		foreach (['noabort', 'REDIRECT_noabort'] as $key) {
			if (!empty($server[$key])) {
				return true;
			}
		}

		return false;
	}
}
