<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

add_action('boxo_flush_postal_code_cache', 'Boxo_Return_Api::flush_cache');

if (!class_exists('Boxo_Setup')) {
    class Boxo_Setup
    {
        /**
         * @return void
         */
        public static function handle_activation()
        {
            // Prevent duplicate scheduled events.
            if (wp_next_scheduled('boxo_flush_postal_code_cache') === false) {
                $timezone = wp_timezone();
                $midnight = new DateTime('tomorrow midnight', $timezone);
                wp_schedule_event($midnight->getTimestamp(), 'daily', 'boxo_flush_postal_code_cache');
            }
        }

        /**
         * @return void
         */
        public static function handle_deactivation()
        {
            wp_clear_scheduled_hook('boxo_flush_postal_code_cache');
        }
    }
}
