<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_Eligible')) {
    class Boxo_Eligible
    {
        /**
         * Check whether an order is eligible to use BOXO, depending on various factors.
         * @param array{
         *     local_pickup: bool,
         *     country: string,
         *     cart_limit: int|null,
         *     cart_contents_count: int,
         *     category_allow_mode: string,
         *     category_allow_mode_ids: array<int>,
         *     product_allow_mode: string,
         *     product_allow_mode_ids: array<int>,
         *     cart_products: array<array{id: int, category_ids: array<int>}>
         * } $params
         * @return array{eligible: bool, reason: string|null}
         */
        public static function eligible($params)
        {
            [
                'local_pickup' => $local_pickup,
                'country' => $country,
                'cart_limit' => $cart_limit,
                'cart_contents_count' => $cart_contents_count,
                'category_allow_mode' => $category_allow_mode,
                'category_allow_mode_ids' => $category_allow_mode_ids,
                'product_allow_mode' => $product_allow_mode,
                'product_allow_mode_ids' => $product_allow_mode_ids,
                'cart_products' => $cart_products,
            ] = $params;

            // Local pickup is not eligible.
            if ($local_pickup) {
                return [
                    'eligible' => false,
                    'reason' => 'Not available for local pickup',
                ];
            }

            // Country must be The Netherlands.
            if ($country !== 'NL') {
                return [
                    'eligible' => false,
                    'reason' => 'Not available in country',
                ];
            }

            // Check cart limit.
            if ($cart_limit !== null && $cart_contents_count > $cart_limit) {
                return [
                    'eligible' => false,
                    'reason' =>  'Item count exceeds cart limit',
                ];
            }

            // Check eligibility for all cart products. Product checks override category checks.
            foreach ($cart_products as $product) {
                // Check product ID.
                switch ($product_allow_mode) {
                    case Boxo_Constants::PRODUCT_ALLOW_MODE_ALL:
                        // Do nothing.
                        break;
                    case Boxo_Constants::PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED:
                        // If product is excluded: not eligible (overrides category check).
                        if (in_array($product['id'], $product_allow_mode_ids, true)) {
                            return productNotEligible($product['id']);
                        }
                        break;
                    case Boxo_Constants::PRODUCT_ALLOW_MODE_INCLUDED_ONLY:
                        // If product is explicitly included: skip category check for this product.
                        if (in_array($product['id'], $product_allow_mode_ids, true)) {
                            continue 2;
                        }
                        // Otherwise, check the category filter. If there is no category filter,
                        // the product filter works as an 'only' filter. Therefore this product
                        // is not eligible.
                        if ($category_allow_mode === Boxo_Constants::CATEGORY_ALLOW_MODE_ALL) {
                            return productNotEligible($product['id']);
                        }
                        break;
                }
                // Check category IDs.
                switch ($category_allow_mode) {
                    case Boxo_Constants::CATEGORY_ALLOW_MODE_ALL:
                        // Do nothing.
                        break;
                    case Boxo_Constants::CATEGORY_ALLOW_MODE_ALL_EXCEPT_EXCLUDED:
                        // If any category is excluded: not eligible.
                        if (count(array_intersect($product['category_ids'], $category_allow_mode_ids)) > 0) {
                            return productNotEligible($product['id']);
                        }
                        break;
                    case Boxo_Constants::PRODUCT_ALLOW_MODE_INCLUDED_ONLY:
                        // If any category is not included: not eligible.
                        if (count(array_diff($product['category_ids'], $category_allow_mode_ids)) > 0) {
                            return productNotEligible($product['id']);
                        }
                        break;
                }
            }
            return [
                'eligible' => true,
                'reason' => null,
            ];
        }
    }
}

/**
 * @param int $product_id
 * @return array{eligible: bool, reason: string|null}
 */
function productNotEligible($product_id)
{
    return [
        'eligible' => false,
        'reason' => 'Product not eligible: ' . $product_id,
    ];
};
