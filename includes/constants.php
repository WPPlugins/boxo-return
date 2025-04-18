<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_Constants')) {
    class Boxo_Constants {
        public const PACKAGING_REUSABLE = 'reusable';
        public const PACKAGING_DISPOSABLE = 'disposable';
    }
}
