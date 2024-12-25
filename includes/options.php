<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
    exit;
}

if (!class_exists('Boxo_Options')) {
    class Boxo_Options {
        public const PRODUCT_ALLOW_MODE_ALL = 'all';
        public const PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED = 'all_except_excluded';
        public const PRODUCT_ALLOW_MODE_INCLUDED_ONLY = 'included_only';
        public const DEFAULT_PACKAGING_REUSABLE = 'reusable';
        public const DEFAULT_PACKAGING_DISPOSABLE = 'disposable';

        private const DEFAULT_OPTIONS = [
            'api_key' => '',
            'deposit_cents' => 395,
            'disposable_fee_enabled' => false,
            'disposable_fee_cents' => 25,
            'default_packaging' => self::DEFAULT_PACKAGING_REUSABLE,
            'info_url' => '',
            'product_allow_mode' => self::PRODUCT_ALLOW_MODE_ALL,
            'excluded_product_ids' => '',
            'included_product_ids' => '',
        ];

        private static function option($key) {
            $options = get_option('boxo_options', self::DEFAULT_OPTIONS);
            if (isset($options[$key])) {
                return $options[$key];
            }
            return self::DEFAULT_OPTIONS[$key];
        }

        /**
         * @return string API key for Boxo Return API.
         */
        public static function api_key() {
            return self::option("api_key");
        }

        /**
         * @return int Deposit amount charged to the customer in cents.
         */
        public static function deposit_cents() {
            return self::option("deposit_cents");
        }

        /**
         * @return bool Whether a fee should be charged for disposable packaging.
         */
        public static function disposable_fee_enabled() {
            return self::option("disposable_fee_enabled");
        }

        /**
         * @return bool Optional fee for disposable packaging in cents.
         */
        public static function disposable_fee_cents() {
            return self::option("disposable_fee_cents");
        }

        /**
         * @return string URL of an optional information page.
         */
        public static function info_url() {
            return self::option("info_url");
        }

        /**
         * @return string Decides which products are allowed in Boxo packaging. 
         * Boxo packaging will only be offered if all products in cart are allowed.
         */
        public static function product_allow_mode() {
            return self::option("product_allow_mode");
        }

        /**
         * @return string Comma-separated list of excluded product IDs.
         */
        public static function excluded_product_ids() {
            return self::option("excluded_product_ids");
        }

        /**
         * @return string Comma-separated list of included product IDs.
         */
        public static function included_product_ids() {
            return self::option("included_product_ids");
        }

        /**
         * @return string Default packaging selected in checkout. 
         */
        public static function default_packaging() {
            return self::option("default_packaging");
        }
    }
}
