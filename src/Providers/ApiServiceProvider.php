<?php

namespace Domos\Core\Providers;

use Domos\Core\ColorChoice;
use Domos\Core\DOMOS;
use Domos\Core\Exceptions\CannotConnectToDomos;
use Domos\Core\Exceptions\CouldNotSync;
use Domos\Core\Exceptions\InvalidInquiry;
use Domos\Core\Exceptions\PluginNotConfigured;
use Domos\Core\Support\ColorShades;

class ApiServiceProvider implements Provider
{
    public function register()
    {
        add_action('rest_api_init', function () {
            register_rest_route('domos/admin', '/sync', [
                'methods' => 'POST',
                'callback' => function (\WP_REST_Request $request) {
                    return $this->sync();
                },
                'permission_callback' => function () {
                    // check if user can manage options
                    return current_user_can('manage_options');
                },
            ]);

			register_rest_route('domos/admin', '/sync-status', [
                'methods' => 'GET',
                'callback' => function () {
                    $run = \Domos\Core\Sync\SyncRunStatus::get();

                    if ($run === null) {
                        return null;
                    }

                    // The admin screen decides whether the run is hanging with the
                    // same threshold the orchestrator uses, so this is the only place
                    // they can drift apart.
                    return array_merge($run, [
                        'stall_after' => \Domos\Core\Sync\SyncRunStatus::STALL_AFTER,
                    ]);
                },
                'permission_callback' => function () {
                    return current_user_can('manage_options');
                },
            ]);

			register_rest_route('domos/admin', '/sync-cancel', [
                'methods' => 'POST',
                'callback' => function () {
                    return DOMOS::instance()->sync->cancel();
                },
                'permission_callback' => function () {
                    return current_user_can('manage_options');
                },
            ]);

			register_rest_route('domos/admin', '/save-api-settings', [
                'methods' => 'POST',
                'callback' => function (\WP_REST_Request $request) {
					$url = $request->get_param('url');
					$token = $request->get_param('token');
					$languages = $request->get_param('languages') ?? [];

					if (!is_array($languages)) {
						$languages = [];
					}

					return $this->saveApiSettings($url, $token, $languages ?? []);
                },
                'permission_callback' => function () {
                    // check if user can manage options
                    return current_user_can('manage_options');
                },
            ]);

			register_rest_route('domos/admin', '/save-color-settings', [
                'methods' => 'POST',
                'callback' => function (\WP_REST_Request $request) {
					return $this->saveColorSettings($request->get_param('color'), $request->get_param('custom_color'));
                },
                'permission_callback' => function () {
                    return current_user_can('manage_options');
                },
            ]);

			register_rest_route('domos/inquiry', '/submit', [
                'methods' => 'POST',
                'callback' => function (\WP_REST_Request $request) {
					$jsonBody = $request->get_json_params();

					// This route is public, so the body is untrusted input: a missing,
					// scalar or list payload used to reach a typed array argument and
					// turn into an uncaught TypeError (a 500 with the error in the
					// response) instead of a plain bad request. The endpoint expects an
					// object, so a JSON array - including the empty one a `{}` body
					// decodes to - is rejected here rather than sent upstream.
					if (!is_array($jsonBody) || array_is_list($jsonBody)) {
						return new \WP_Error(
							'validation',
							'Es wurde keine gültige Anfrage übermittelt.',
							['status' => 400]
						);
					}

					return $this->passInquiryToDomos($jsonBody);
                },
                'permission_callback' => function () {
                    return true;
                },
            ]);
        });
    }

    protected function logThrowable(\Throwable $th)
    {
        error_log(print_r([
            'message' => $th->getMessage(),
            'file' => $th->getFile(),
            'line' => $th->getLine(),
            'trace' => $th->getTrace(),
        ], true));
    }

    public function boot()
    {
    }

	protected function sync()
	{
		try {
			if (DOMOS::instance()->url() === null) {
				return new \WP_Error('no_url', 'Es wurde noch keine URL angegeben.');
			}

            $result = DOMOS::instance()->sync->start();

            return [
                'started' => !$result['already_running'],
                'run' => $result['run'],
            ];
        } catch (CouldNotSync $th) {
            $this->logThrowable($th);

            return new \WP_Error($th->errorCode, $th->getMessage());
        } catch (\Throwable $th) {
            $this->logThrowable($th);

            $fileAndLine = "{$th->getFile()}:{$th->getLine()}";

            if (WP_DEBUG) {
                $message = $th->getMessage()." [$fileAndLine]";
            } else {
                $message = 'Ein unbekannter Fehler ist aufgetreten.';
            }

            return new \WP_Error('unknown', $message);
        }
	}

	protected function saveApiSettings(string $url, ?string $token = null, array $languages = [])
	{
		$options = DOMOS::instance()->options;

		// Starts with https://
		if (substr($url, 0, 8) !== 'https://') {
			return new \WP_Error('invalid_url', 'Die URL muss mit https:// beginnen.');
		}

		// sanitize, and drop a trailing slash before validating: pasting
		// "https://kunde.immocore.app/" is the normal case, and the suffix check
		// below is anchored to the end of the string.
		$url = rtrim(filter_var($url, FILTER_SANITIZE_URL), '/');

		// Ends with .domos.test or .domos.app or .immocore.test or .immocore.app
		if (!preg_match('/\.domos\.(test|app)$/', $url) && !preg_match('/\.immocore\.(test|app)$/', $url)) {
			return new \WP_Error('invalid_url', 'Die URL muss folgende Endungen haben: .domos.test, .domos.app, .immocore.test, .immocore.app');
		}

		try {
			$options->url->set($url);
		} catch (\Exception $th) {
			return new \WP_Error('invalid_url', 'Die URL ist ungültig.');
		}

		try {
			$options->token->set($token);
		} catch (\Exception $th) {
			return new \WP_Error('invalid_token', 'Der Token ist ungültig.');
		}

		try {
			DOMOS::instance()->api->setHost($url);
			$data = DOMOS::instance()->api->whoami();
			DOMOS::instance()->storeBranding($data);

			if (isset($data['customer']) && isset($data['customer']['name'])) {
				$message = "Hallo, {$data['customer']['name']}!";
			} else {
				$message = 'Verbindung hergestellt.';
			}

			if (isset($data['customer']) && isset($data['customer']['language'])) {
				$language = $data['customer']['language'];

				$language = strtolower($language);

				if (strlen($language) !== 2) {
					$language = 'de';
				}
			} else {
				$language = 'de';
			}


			$languages = array_filter($languages, fn ($lang) => strlen($lang) === 2 && $lang !== $language);
			$languages = array_map(fn ($language) => strtolower($language), $languages);
			$languages = array_unique($languages);
			$languages = array_values($languages);

			$options->languages->set($languages);
			$options->default_language->set($language);

			return [
				'success' => true,
				'message' => $message,
				'languages' => $languages,
				'default_language' => $language,
			];
		} catch (CannotConnectToDomos $th) {
			$this->logThrowable($th);

			return new \WP_Error($th->errorCode, $th->getMessage());
		} catch (\Throwable $th) {
			$this->logThrowable($th);

			return new \WP_Error('unknown', WP_DEBUG
				? $th->getMessage()
				: 'Ein unbekannter Fehler ist aufgetreten.'
			);
		}
	}

	/**
	 * Stores the color of the lists and exposé pages: immocore's primary or secondary brand color, or an own
	 * hex color, which "custom" needs.
	 *
	 * @param mixed $color A value of ColorChoice.
	 * @param mixed $customColor A hex color like "#2e7d32"; only checked and stored for "custom".
	 */
	protected function saveColorSettings($color, $customColor)
	{
		$choice = is_string($color) ? ColorChoice::tryFrom($color) : null;

		if ($choice === null) {
			return new \WP_Error('invalid_color', 'Bitte eine der angebotenen Farben wählen.', ['status' => 400]);
		}

		if ($choice === ColorChoice::Custom && ! ColorShades::isHex($customColor)) {
			return new \WP_Error('invalid_custom_color', 'Die eigene Farbe muss ein Hex-Farbwert wie #2e7d32 sein.', ['status' => 400]);
		}

		$options = DOMOS::instance()->options;
		$options->color->set($choice->value);

		if ($choice === ColorChoice::Custom) {
			$options->custom_color->set(strtolower($customColor));
		}

		return [
			'success' => true,
			'color' => $choice->value,
			'custom_color' => $choice === ColorChoice::Custom ? strtolower($customColor) : $options->custom_color->fresh(),
		];
	}

	protected function passInquiryToDomos(array $json)
	{
		try {
			return DOMOS::instance()->api->inquireRaw($json);
		} catch (InvalidInquiry $exception) {
			return new \WP_Error('validation', $exception->getMessage(), $exception->errorData);
		} catch (CannotConnectToDomos $exception) {
			return new \WP_Error('cannot_connect_to_domos', $exception->getMessage());
		} catch (\Throwable $exception) {
			// Never dump the throwable here: this route is reachable without
			// authentication, so a var_dump() would hand an anonymous caller the
			// server's file paths, the plugin's internals and a full stack trace
			// (it did, whenever the immocore URL was not configured yet).
			$this->logThrowable($exception);

			return new \WP_Error('unknown', $exception->getMessage());
		}
	}
}
