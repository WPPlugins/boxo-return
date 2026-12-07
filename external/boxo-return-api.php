<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

// BOXO Return API base URL can be overwritten for development.
$boxo_return_api_base_url = defined('BOXO_RETURN_API_BASE_URL') && is_string(BOXO_RETURN_API_BASE_URL)
    ? BOXO_RETURN_API_BASE_URL
    : 'https://api.boxo.nu';

if (!class_exists('Boxo_Return_Api')) {
    class Boxo_Return_Api
    {
        private const BOXO_RETURN_API_TIMEOUT_SECONDS = 5;

        /**
         * Check the availability of BOXO for a particular postal code, using the Boxo Return API.
         * Results are cached under the hood.
         * @param string $postal_code
         * @return array{success: bool, available: bool|null, cached: bool}
         */
        public static function service_available($postal_code)
        {
            // Get cached result.
            $transient = get_transient(self::TRANSIENT_PREFIX . $postal_code);
            if (
                is_array($transient) &&
                isset($transient['available']) &&
                is_bool($transient['available'])
            ) {
                return [
                    'success' => true,
                    'available' => $transient['available'],
                    'cached' => true,
                ];
            }

            // Check availability.
            $res = self::service_available_inner($postal_code);
            if ($res['success'] && is_bool($res['available'])) {
                // Cache result.
                set_transient(
                    self::TRANSIENT_PREFIX . $postal_code,
                    ['available' => $res['available']],
                    self::TRANSIENT_EXPIRATION_SECONDS
                );
            }
            $res['cached'] = false;
            return $res;
        }

        /**
         * @param string $postal_code
         * @return array{success: bool, available: bool|null}
         */
        private static function service_available_inner($postal_code)
        {
            global $boxo_return_api_base_url;
            if (!is_string($boxo_return_api_base_url)) {
                return [
                    'success' => false,
                    'available' => null,
                ];
            }
            $url = $boxo_return_api_base_url . '/checkout/service-available/' . $postal_code;

            $boxo_res = wp_remote_get($url, [
                'headers' => ['X-Api-Key' => Boxo_Options::api_key()],
                'timeout' => self::BOXO_RETURN_API_TIMEOUT_SECONDS,
            ]);

            if (is_wp_error($boxo_res)) {
                self::log_error(
                    $postal_code,
                    'wp_remote_get error: ' . wp_json_encode($boxo_res->errors)
                );
                return [
                    'success' => false,
                    'available' => null,
                ];
            }

            if ($boxo_res['response']['code'] !== 200) {
                self::log_error(
                    $postal_code,
                    implode(" ", [
                        'Error:',
                        $url,
                        $boxo_res['response']['code'],
                        $boxo_res['response']['message'],
                        'Response:',
                        wp_json_encode($boxo_res)
                    ])
                );
                return [
                    'success' => false,
                    'available' => null,
                ];
            };

            $body = json_decode(wp_remote_retrieve_body($boxo_res));
            if (!is_object($body) || !property_exists($body, 'available') || !is_bool($body->available)) {
                self::log_error(
                    $postal_code,
                    'Unexpected response: ' . wp_json_encode($boxo_res)
                );
                return [
                    'success' => false,
                    'available' => null,
                ];
            }

            return [
                'success' => true,
                'available' => $body->available,
            ];
        }

        // Adding the plugin version to invalidate all transients on plugin update.
        private const TRANSIENT_PREFIX = 'boxo_available_' . BOXO_RETURN_PLUGIN_VERSION . '_';
        private const TRANSIENT_EXPIRATION_SECONDS = 5 * MINUTE_IN_SECONDS;

        // Prefix for the option name of a transient when it is stored in the database.
        // If transients are stored in object cache, flushing is assumed to take place outside of the plugin.
        public const WP_TRANSIENT_OPTION_NAME_PREFIX = '_transient_timeout_';

        /**
         * Flush the cache, since WordPress does not automatically remove expired transients from the database.
         * @return void
         */
        public static function flush_cache()
        {
            global $wpdb;
            if (!($wpdb instanceof wpdb)) {
                return;
            }

            $pattern = esc_sql(self::WP_TRANSIENT_OPTION_NAME_PREFIX . self::TRANSIENT_PREFIX . '%');
            $table = esc_sql($wpdb->options);
            $sql = $wpdb->prepare(
                // @phpstan-ignore argument.type (Since WordPress 6.2.0, this can be solved nicely with %i, but this solution is not used out of backwards compatibility.)
                "SELECT option_name FROM $table WHERE option_name LIKE '%s'",
                $pattern
            );
            $option_names = $wpdb->get_col($sql);

            foreach ($option_names as $name) {
                if (!is_string($name)) {
                    return;
                }
                $key = str_replace(self::WP_TRANSIENT_OPTION_NAME_PREFIX, '', $name);

                delete_transient($key);
            }
        }

        /**
         * @param string $postal_code
         * @param string $message
         * @return void
         */
        private static function log_error($postal_code, $message)
        {
            wc_get_logger()->error(
                "[$postal_code] $message",
                array('source' => 'boxo-return'),
            );
        }
    }
}
