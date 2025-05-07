<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_Options')) {
    class Boxo_Options {
        public const PRODUCT_ALLOW_MODE_ALL = 'all';
        public const PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED = 'all_except_excluded';
        public const PRODUCT_ALLOW_MODE_INCLUDED_ONLY = 'included_only';
        public const SELECTION_MODE_CHOICE = 'choice';
        public const SELECTION_MODE_FORCE_REUSABLE = 'force_reusable';
        public const PICKER_POSITION_BEFORE_SHIPPING = 'before_shipping';
        public const PICKER_POSITION_AFTER_ORDER_NOTES = 'after_order_notes';
        public const DEFAULT_PACKAGING_REUSABLE = Boxo_Constants::PACKAGING_REUSABLE;
        public const DEFAULT_PACKAGING_DISPOSABLE = Boxo_Constants::PACKAGING_DISPOSABLE;

        private const DEFAULT_OPTIONS = [
            'api_key' => '',
            'deposit_cents' => 395,
            'disposable_fee_enabled' => false,
            'disposable_fee_cents' => 25,
            'selection_mode' => self::SELECTION_MODE_CHOICE,
            'picker_position' => self::PICKER_POSITION_BEFORE_SHIPPING,
            'default_packaging' => self::DEFAULT_PACKAGING_REUSABLE,
            'info_url' => '',
            'product_allow_mode' => self::PRODUCT_ALLOW_MODE_ALL,
            'excluded_product_ids' => '',
            'included_product_ids' => '',
            'cart_limit_enabled' => false,
            'cart_limit' => 5,
        ];

        private static function option($key) {
            $options = get_option('boxo_options', self::DEFAULT_OPTIONS);
            if (isset($options[$key])) {
                return $options[$key];
            }
            return self::DEFAULT_OPTIONS[$key];
        }

        /**
         * @return string API key for BOXO Return API.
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
         * @return bool Optional fee for disposable packaging in cents. The fee is taxable and the amount is considered to include any taxes.
         */
        public static function disposable_fee_cents() {
            return self::option("disposable_fee_cents");
        }

        /**
         * @return string How the packaging will be selected.
         * One of the following constants:  
         * - SELECTION_MODE_CHOICE: customer can choose between reusable and disposable packaging.
         * - SELECTION_MODE_FORCE_REUSABLE: reusable packaging will be selected if available.
         */
        public static function selection_mode() {
            return self::option("selection_mode");
        }

        /**
         * @return string Position of the packaging picker on the checkout page.
         */
        public static function picker_position() {
            return self::option("picker_position");
        }

        /**
         * @return string Default packaging selected in checkout. 
         * One of the following constants:  
         * - DEFAULT_PACKAGING_REUSABLE: reusable packaging is selected by default.
         * - DEFAULT_PACKAGING_DISPOSABLE: disposable packaging is selected by default.
         */
        public static function default_packaging() {
            return self::option("default_packaging");
        }

        /**
         * @return string URL of an optional information page.
         */
        public static function info_url() {
            return self::option("info_url");
        }

        /**
         * @return string Decides which products are allowed in reusable packaging. 
         * One of the following constants:  
         * - PRODUCT_ALLOW_MODE_ALL: all products are allowed.
         * - PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED: reusable packaging is not allowed if the order contains one or more excluded products.
         * - PRODUCT_ALLOW_MODE_INCLUDED_ONLY: reusable packaging is only allowed if all products in the order are in the included products list. 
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
         * @return bool If cart limit is enabled, reusable packaging will not be offered 
         * if the total cart quantity exceeds the cart limit.
         */
        public static function cart_limit_enabled() {
            return self::option("cart_limit_enabled");
        }

        /**
         * @return int If cart limit is enabled, reusable packaging will not be offered
         * if the total cart quantity exceeds this limit. 
         */
        public static function cart_limit() {
            return self::option("cart_limit");
        }
    }
}
