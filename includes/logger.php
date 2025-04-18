<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

// Wait until WooCommerce has loaded.
add_action('woocommerce_init', 'Boxo_Browser_Logger::init', 10);

if (!class_exists('Boxo_Browser_Logger')) {
    /**
     * Allows logging to the browser console from the server.
     */
    class Boxo_Browser_Logger {
        public static function init() {
            add_action('wp_footer', 'Boxo_Browser_Logger::output_logs');
        }

        public static function output_logs() {
            $session = WC()->session;
            if (!$session) {
                return;
            }

            $log = $session->get('boxo_log');
            if (is_array($log)) {
                echo '<script>';
                foreach ($log as $message) {
                    echo 'console.log("[BOXO Return] ' . $message . '");';
                }
                echo '</script>';
                $session->__unset('boxo_log');
            }
        }

        /**
         * Log to the browser console.
         */
        public static function log(string $message) {
            $session = WC()->session;
            if (!$session) {
                return;
            }

            $log = $session->get('boxo_log');
            if (!is_array($log)) {
                $log = [];
            }
            array_push($log, $message);
            $session->set('boxo_log', $log);
        }
    }
}
