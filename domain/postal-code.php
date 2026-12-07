<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_Postal_Code')) {
    class Boxo_Postal_Code
    {
        /**
         * @param string $postal_code_raw
         * @return array{valid: bool, postal_code: string|null}
         */
        public static function parse($postal_code_raw)
        {
            $parsed = strtoupper(str_replace(" ", "", $postal_code_raw));
            if (preg_match('/^\d{4}[A-Z]{2}$/', $parsed) !== 1) {
                return [
                    'valid' => false,
                    'postal_code' => null,
                ];
            }
            return [
                'valid' => true,
                'postal_code' => $parsed,
            ];
        }
    }
}
