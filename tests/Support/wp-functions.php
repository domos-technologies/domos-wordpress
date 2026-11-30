<?php

declare(strict_types=1);

use Domos\Core\Tests\Support\WpState;

/**
 * Minimal WordPress function doubles, just enough to exercise the plugin's own
 * logic without a WordPress install. Each double delegates to WpState so tests
 * can arrange input and assert on output.
 *
 * This file is only ever loaded by the PHPUnit bootstrap (tests/bootstrap.php).
 * It is not autoloaded, and it must never be loaded alongside WordPress core -
 * these declarations are unconditional, so a real WordPress would collide with
 * them. If integration tests against a real install are ever added, they need
 * their own bootstrap.
 */

if (! defined('ABSPATH') && PHP_SAPI !== 'cli') {
	exit(1);
}

function get_option(string $option, mixed $default = false): mixed
{
	$state = WpState::instance();

	return array_key_exists($option, $state->options) ? $state->options[$option] : $default;
}

function add_option(string $option, mixed $value = ''): bool
{
	$state = WpState::instance();

	if (array_key_exists($option, $state->options)) {
		return false;
	}

	$state->options[$option] = $value;

	return true;
}

function update_option(string $option, mixed $value): bool
{
	WpState::instance()->options[$option] = $value;

	return true;
}

function delete_option(string $option): bool
{
	unset(WpState::instance()->options[$option]);

	return true;
}

function get_post_meta(int|string $postId, string $key = '', bool $single = false): mixed
{
	$state = WpState::instance();
	$postId = (int) $postId;

	if ($key === '') {
		return $state->postMeta[$postId] ?? [];
	}

	$value = $state->postMeta[$postId][$key] ?? null;

	// WordPress returns an empty string for a single missing value and an empty
	// array otherwise, not null. Plugin code (and third-party code) relies on
	// that: `new Foo(get_post_meta(...))` with a string parameter type only
	// survives because the value is '' rather than null.
	if ($single) {
		return $value ?? '';
	}

	return $value === null ? [] : [$value];
}

function update_post_meta(int|string $postId, string $key, mixed $value): bool
{
	WpState::instance()->postMeta[(int) $postId][$key] = $value;

	return true;
}

function add_post_meta(int|string $postId, string $key, mixed $value, bool $unique = false): bool
{
	$postId = (int) $postId;
	$state = WpState::instance();

	if ($unique && array_key_exists($key, $state->postMeta[$postId] ?? [])) {
		return false;
	}

	$state->postMeta[$postId][$key] = $value;

	return true;
}

function delete_post_meta(int|string $postId, string $key): bool
{
	unset(WpState::instance()->postMeta[(int) $postId][$key]);

	return true;
}

/**
 * @param array<string, mixed> $data
 */
function wp_insert_post(array $data, bool $wpError = false): mixed
{
	$state = WpState::instance();

	// Lets a test make the insert fail, which is the branch EstatePost::create()
	// has to turn into CouldNotCreatePost.
	if ($state->insertPostResult !== null) {
		return $state->insertPostResult;
	}

	$id = $state->addPost($data);

	$state->insertedPosts[] = $data;
	$state->savedPosts[] = $data;

	return $id;
}

/**
 * @param array<string, mixed> $data
 */
function wp_update_post(array $data, bool $wpError = false): int
{
	$state = WpState::instance();
	$id = (int) ($data['ID'] ?? 0);

	if (isset($state->posts[$id])) {
		foreach ($data as $key => $value) {
			$state->posts[$id][$key] = $value;
		}

		// The row identity stays an int, whatever the caller passed.
		$state->posts[$id]['ID'] = $id;
	}

	$state->updatedPosts[] = $data;
	$state->savedPosts[] = $data;

	return $id;
}

function get_post(int|string $id): ?WP_Post
{
	$post = WpState::instance()->post((int) $id);

	return $post === null ? null : new WP_Post($post);
}

/**
 * @param array<string, mixed> $args
 */
function wp_remote_get(string $url, array $args = []): mixed
{
	return wp_remote_request($url, $args);
}

/**
 * @param array<string, mixed> $args
 */
function wp_remote_post(string $url, array $args = []): mixed
{
	return wp_remote_request($url, $args);
}

/**
 * @param array<string, mixed> $args
 */
function wp_remote_request(string $url, array $args = []): mixed
{
	$state = WpState::instance();
	$state->httpRequests[] = ['url' => $url, 'args' => $args];

	if ($state->httpResponse !== null) {
		return $state->httpResponse;
	}

	return [
		'headers' => [],
		'body' => '',
		'response' => ['code' => 200, 'message' => 'OK'],
		'cookies' => [],
	];
}

function is_wp_error(mixed $thing): bool
{
	return $thing instanceof WP_Error;
}

function wp_remote_retrieve_response_code(mixed $response): int
{
	return (int) ($response['response']['code'] ?? 0);
}

function wp_remote_retrieve_body(mixed $response): string
{
	return (string) ($response['body'] ?? '');
}

function wp_remote_retrieve_header(mixed $response, string $header): string
{
	return (string) ($response['headers'][$header] ?? '');
}

function wp_trash_post(int|string $id): mixed
{
	$state = WpState::instance();
	$id = (int) $id;
	$state->trashedPosts[] = $id;

	if (isset($state->posts[$id])) {
		$state->posts[$id]['post_status'] = 'trash';
	}

	return $state->post($id);
}

function wp_untrash_post(int|string $id): mixed
{
	$state = WpState::instance();
	$id = (int) $id;
	$state->untrashedPosts[] = $id;

	if (isset($state->posts[$id])) {
		$state->posts[$id]['post_status'] = 'draft';
	}

	return $state->post($id);
}

function admin_url(string $path = ''): string
{
	return 'https://example.test/wp-admin/'.ltrim($path, '/');
}

/**
 * @param array<int, string> $dependencies
 */
function wp_register_script(string $handle, string $src = '', array $dependencies = [], mixed $version = false, bool $inFooter = false): bool
{
	WpState::instance()->registeredScripts[$handle] = [
		'src' => $src, 'dependencies' => $dependencies, 'version' => $version, 'in_footer' => $inFooter,
	];

	return true;
}

/**
 * @param array<int, string> $dependencies
 */
function wp_register_style(string $handle, string $src = '', array $dependencies = [], mixed $version = false): bool
{
	WpState::instance()->registeredStyles[$handle] = [
		'src' => $src, 'dependencies' => $dependencies, 'version' => $version,
	];

	return true;
}

function wp_localize_script(string $handle, string $objectName, array $data): bool
{
	WpState::instance()->localizedScripts[$handle] = ['name' => $objectName, 'data' => $data];

	return true;
}

/*
 * WordPress defines these in wp-includes/default-constants.php, and cron code
 * needs them: the queue library registers its own cron_schedules callback, which
 * multiplies MINUTE_IN_SECONDS.
 */
defined('MINUTE_IN_SECONDS') || define('MINUTE_IN_SECONDS', 60);
defined('HOUR_IN_SECONDS') || define('HOUR_IN_SECONDS', 60 * MINUTE_IN_SECONDS);
defined('DAY_IN_SECONDS') || define('DAY_IN_SECONDS', 24 * HOUR_IN_SECONDS);
defined('WEEK_IN_SECONDS') || define('WEEK_IN_SECONDS', 7 * DAY_IN_SECONDS);
defined('MONTH_IN_SECONDS') || define('MONTH_IN_SECONDS', 30 * DAY_IN_SECONDS);
defined('YEAR_IN_SECONDS') || define('YEAR_IN_SECONDS', 365 * DAY_IN_SECONDS);

/**
 * @return array<string, array{interval: int, display: string}>
 */
function wp_get_schedules(): array
{
	// WordPress merges its own schedules with whatever the filter returns; the
	// double only has to run the filter, since that is where third-party
	// callbacks live and where they can throw.
	return apply_filters('cron_schedules', [
		'hourly' => ['interval' => 3600, 'display' => 'Once Hourly'],
		'daily' => ['interval' => 86400, 'display' => 'Once Daily'],
	]);
}

/**
 * Translations are not the subject of these tests; returning the string keeps
 * WordPress code that translates its labels working.
 */
function __(string $text, string $domain = 'default'): string
{
	return $text;
}

function esc_html__(string $text, string $domain = 'default'): string
{
	return $text;
}

function current_user_can(string $capability): bool
{
	return in_array($capability, WpState::instance()->capabilities, true);
}

/**
 * @param array<string, mixed> $args
 */
function register_rest_route(string $namespace, string $route, array $args = [], bool $override = false): bool
{
	WpState::instance()->restRoutes[] = ['namespace' => $namespace, 'route' => $route, 'args' => $args];

	return true;
}

function rest_url(string $path = ''): string
{
	return 'https://example.test/wp-json/'.ltrim($path, '/');
}

function wp_generate_uuid4(): string
{
	static $counter = 0;

	return sprintf('00000000-0000-4000-8000-%012d', ++$counter);
}

function wp_next_scheduled(string $hook): bool
{
	return in_array($hook, WpState::instance()->scheduledEvents, true);
}

function wp_schedule_event(int $timestamp, string $recurrence, string $hook, array $args = []): bool
{
	WpState::instance()->scheduledEvents[] = $hook;

	return true;
}

function wp_unschedule_hook(string $hook): int
{
	$state = WpState::instance();
	$before = count($state->scheduledEvents);

	$state->scheduledEvents = array_values(array_filter(
		$state->scheduledEvents,
		fn (string $scheduled) => $scheduled !== $hook,
	));

	return $before - count($state->scheduledEvents);
}

function add_action(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): bool
{
	WpState::instance()->actions[$hook][] = $callback;

	return true;
}

/**
 * @param array<string, mixed> $args
 */
function register_post_type(string $postType, array $args = []): object
{
	WpState::instance()->registeredPostTypes[] = ['post_type' => $postType, 'args' => $args];

	return (object) ['name' => $postType];
}

function flush_rewrite_rules(bool $hard = true): void
{
	$state = WpState::instance();
	$state->rewriteRuleFlushes++;

	if ($state->onRewriteRuleFlush !== null) {
		($state->onRewriteRuleFlush)($hard);
	}
}

function add_filter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): bool
{
	WpState::instance()->filters[$hook][] = $callback;

	return true;
}

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
{
	foreach (WpState::instance()->filters[$hook] ?? [] as $callback) {
		$value = $callback($value, ...$args);
	}

	return $value;
}

function do_action(string $hook, mixed ...$args): void
{
	foreach (WpState::instance()->actions[$hook] ?? [] as $callback) {
		$callback(...$args);
	}
}

function add_shortcode(string $tag, callable $callback): void
{
	WpState::instance()->shortcodes[$tag] = $callback;
}

/**
 * @param array<string, mixed> $pairs
 * @param array<string, mixed> $atts
 * @return array<string, mixed>
 */
function shortcode_atts(array $pairs, array $atts, string $shortcode = ''): array
{
	$result = [];

	foreach ($pairs as $name => $default) {
		$result[$name] = array_key_exists($name, $atts) ? $atts[$name] : $default;
	}

	return $result;
}

function esc_attr(string $text): string
{
	return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_url(string $url): string
{
	return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
}

function home_url(string $path = ''): string
{
	return rtrim(WpState::instance()->homeUrl, '/') . '/' . ltrim($path, '/');
}

function user_trailingslashit(string $url): string
{
	return str_ends_with((string) get_option('permalink_structure'), '/') ? rtrim($url, '/') . '/' : rtrim($url, '/');
}

function add_query_arg(string $key, string $value, string $url): string
{
	return $url . (str_contains($url, '?') ? '&' : '?') . $key . '=' . $value;
}

function get_site_url(int|string|null $blog_id = null, string $path = ''): string
{
	return rtrim(WpState::instance()->homeUrl, '/') . ($path !== '' ? '/' . ltrim($path, '/') : '');
}
