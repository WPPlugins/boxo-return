<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_Constants')) {
    class Boxo_Constants
    {
        public const CATEGORY_ALLOW_MODE_ALL = 'all';
        public const CATEGORY_ALLOW_MODE_ALL_EXCEPT_EXCLUDED = 'all_except_excluded';
        public const CATEGORY_ALLOW_MODE_INCLUDED_ONLY = 'included_only';
        public const PACKAGING_REUSABLE = 'reusable';
        public const PACKAGING_DISPOSABLE = 'disposable';
        public const PRODUCT_ALLOW_MODE_ALL = 'all';
        public const PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED = 'all_except_excluded';
        public const PRODUCT_ALLOW_MODE_INCLUDED_ONLY = 'included_only';
    }
}
