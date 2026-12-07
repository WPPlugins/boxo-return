<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_Options')) {
    class Boxo_Options
    {
        public const SELECTION_MODE_CHOICE = 'choice';
        public const SELECTION_MODE_FORCE_REUSABLE = 'force_reusable';
        public const DEFAULT_PACKAGING_REUSABLE = Boxo_Constants::PACKAGING_REUSABLE;
        public const DEFAULT_PACKAGING_DISPOSABLE = Boxo_Constants::PACKAGING_DISPOSABLE;

        private const DEFAULT_OPTIONS = [
            'api_key' => '',
            'deposit_cents' => 395,
            'disposable_fee_enabled' => false,
            'disposable_fee_cents' => 25,
            'selection_mode' => self::SELECTION_MODE_CHOICE,
            'default_packaging' => self::DEFAULT_PACKAGING_REUSABLE,
            'info_url' => '',
            'category_allow_mode' => Boxo_Constants::CATEGORY_ALLOW_MODE_ALL,
            'excluded_category_ids' => '',
            'included_category_ids' => '',
            'product_allow_mode' => Boxo_Constants::PRODUCT_ALLOW_MODE_ALL,
            'excluded_product_ids' => '',
            'included_product_ids' => '',
            'cart_limit_enabled' => false,
            'cart_limit' => 5,
        ];

        /**
         * @param string $key
         * @return mixed
         */
        private static function option($key)
        {
            $options = get_option('boxo_options', self::DEFAULT_OPTIONS);
            if (!is_array($options) || !isset($options[$key])) {
                return self::DEFAULT_OPTIONS[$key];
            }
            return $options[$key];
        }

        /**
         * @return string API key for BOXO Return API.
         */
        public static function api_key()
        {
            $val = self::option('api_key');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['api_key'];
            }
            return $val;
        }

        /**
         * @return int Deposit amount charged to the customer in cents.
         */
        public static function deposit_cents()
        {
            $val = self::option('deposit_cents');
            if (!is_string($val) || !is_numeric($val)) {
                return self::DEFAULT_OPTIONS['deposit_cents'];
            }
            return intval($val);
        }

        /**
         * @return bool Whether a fee should be charged for disposable packaging.
         */
        public static function disposable_fee_enabled()
        {
            $val = self::option('disposable_fee_enabled');
            if (!is_bool($val)) {
                return self::DEFAULT_OPTIONS['disposable_fee_enabled'];
            }
            return $val;
        }

        /**
         * @return int Optional fee for disposable packaging in cents. The fee is taxable and the amount is considered to include any taxes.
         */
        public static function disposable_fee_cents()
        {
            $val = self::option('disposable_fee_cents');
            if (!is_string($val) || !is_numeric($val)) {
                return self::DEFAULT_OPTIONS['disposable_fee_cents'];
            }
            return intval($val);
        }

        /**
         * @return string How the packaging will be selected.
         * One of the following constants:
         * - SELECTION_MODE_CHOICE: customer can choose between reusable and disposable packaging.
         * - SELECTION_MODE_FORCE_REUSABLE: reusable packaging will be selected if available.
         */
        public static function selection_mode()
        {
            $val = self::option('selection_mode');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['selection_mode'];
            }
            return $val;
        }

        /**
         * @return string Default packaging selected in checkout.
         * One of the following constants:
         * - DEFAULT_PACKAGING_REUSABLE: reusable packaging is selected by default.
         * - DEFAULT_PACKAGING_DISPOSABLE: disposable packaging is selected by default.
         */
        public static function default_packaging()
        {
            $val = self::option('default_packaging');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['default_packaging'];
            }
            return $val;
        }

        /**
         * @return string URL of an optional information page.
         */
        public static function info_url()
        {
            $val = self::option('info_url');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['info_url'];
            }
            return $val;
        }

        /**
         * @return string Decides which categories are allowed in reusable packaging.
         * One of the following constants:
         * - CATEGORY_ALLOW_MODE_ALL: all categories are allowed.
         * - CATEGORY_ALLOW_MODE_ALL_EXCEPT_EXCLUDED: reusable packaging is not allowed if the order contains one or more excluded categories.
         * - CATEGORY_ALLOW_MODE_INCLUDED_ONLY: reusable packaging is only allowed if all categories in the order are in the included categories list.
         */
        public static function category_allow_mode()
        {
            $val = self::option('category_allow_mode');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['category_allow_mode'];
            }
            return $val;
        }

        /**
         * @return string Comma-separated list of excluded category IDs.
         */
        public static function excluded_category_ids()
        {
            $val = self::option('excluded_category_ids');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['excluded_category_ids'];
            }
            return $val;
        }

        /**
         * @return string Comma-separated list of included category IDs.
         */
        public static function included_category_ids()
        {
            $val = self::option('included_category_ids');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['included_category_ids'];
            }
            return $val;
        }

        /**
         * @return string Decides which products are allowed in reusable packaging. Product allow mode
         * settings override category allow mode settings when both apply to the same product.
         * One of the following constants:
         * - PRODUCT_ALLOW_MODE_ALL: all products are allowed.
         * - PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED: reusable packaging is not allowed if the order contains one or more excluded products.
         * - PRODUCT_ALLOW_MODE_INCLUDED_ONLY: reusable packaging is only allowed if all products in the order are in the included products list.
         */
        public static function product_allow_mode()
        {
            $val = self::option('product_allow_mode');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['product_allow_mode'];
            }
            return $val;
        }

        /**
         * @return string Comma-separated list of excluded product IDs.
         */
        public static function excluded_product_ids()
        {
            $val = self::option('excluded_product_ids');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['excluded_product_ids'];
            }
            return $val;
        }

        /**
         * @return string Comma-separated list of included product IDs.
         */
        public static function included_product_ids()
        {
            $val = self::option('included_product_ids');
            if (!is_string($val)) {
                return self::DEFAULT_OPTIONS['included_product_ids'];
            }
            return $val;
        }

        /**
         * @return bool If cart limit is enabled, reusable packaging will not be offered
         * if the total cart quantity exceeds the cart limit.
         */
        public static function cart_limit_enabled()
        {
            $val = self::option('cart_limit_enabled');
            if (!is_bool($val)) {
                return self::DEFAULT_OPTIONS['cart_limit_enabled'];
            }
            return $val;
        }

        /**
         * @return int If cart limit is enabled, reusable packaging will not be offered
         * if the total cart quantity exceeds this limit.
         */
        public static function cart_limit()
        {
            $val = self::option('cart_limit');
            if (!is_string($val) || !is_numeric($val)) {
                return self::DEFAULT_OPTIONS['cart_limit'];
            }
            return intval($val);
        }
    }
}
