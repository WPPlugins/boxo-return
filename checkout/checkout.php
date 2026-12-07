<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

use Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils;

// Add Boxo features to checkout page after WooCommerce has loaded.
add_action('woocommerce_init', 'Boxo_Checkout::init');

// On trigger, eg. change in packaging selection, an AJAX request is made to
// ?wc-ajax=update-order-review. This request contains the selected packaging.
// This value is normally added to the AJAX because the form with class="checkout"
// is serialized as post_data. However, when the plugin inputs are outside of the
// checkout form, this does not work. To solve this, the selected packaging is
// also added to the AJAX request by script.
if (!class_exists('Boxo_Checkout')) {
    class Boxo_Checkout
    {
        private const DEFAULT_INFO_URL = 'https://www.boxo.nu';
        private const RETURN_POINT_URL = 'https://boxo.nl/inleverpunten';

        /**
         * @return void
         */
        public static function init()
        {
            // Add css and javascript.
            add_action('wp_enqueue_scripts', 'Boxo_Checkout::enqueue_scripts');

            // Log plugin version to browser console.
            add_action('wp_head', 'Boxo_Checkout::log_plugin_version');

            // Add packaging field.
            add_action('woocommerce_review_order_before_shipping', 'Boxo_Checkout::add_packaging_field');

            // Add deposit or disposable fee to total price.
            add_action('woocommerce_cart_calculate_fees', 'Boxo_Checkout::calculate_fees');

            // Add packaging field to order meta.
            add_action('woocommerce_checkout_update_order_meta', 'Boxo_Checkout::update_order_meta');
        }

        /**
         * @return void
         */
        public static function enqueue_scripts()
        {
            if (!Boxo_Checkout::should_load()) {
                return;
            }
            wp_enqueue_style('boxo_checkout', plugins_url('boxo-checkout.css', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
            wp_enqueue_script_module('boxo_checkout', plugins_url('boxo-checkout.js', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
            add_filter(
                'script_module_data_boxo_checkout',
                function ($data) {
                    // If filter arg type is incorrect due to external code, just get out of the way and return the arg.
                    if (!is_array($data)) {
                        return $data;
                    }
                    // @phpstan-ignore function.alreadyNarrowedType (method_exists is used to support older WooCommerce versions, it can be removed later.)
                    if (method_exists(CartCheckoutUtils::class, 'is_checkout_block_default')) {
                        $data['isBlocksCheckout'] = CartCheckoutUtils::is_checkout_block_default();
                    }
                    return $data;
                }
            );
        }

        /**
         * @return void
         */
        public static function log_plugin_version()
        {
            $boxo_version_safe = BOXO_RETURN_PLUGIN_VERSION;
            echo <<<HTML
            <script>
                console.info('[BOXO Return] $boxo_version_safe')
            </script>
            HTML;
        }

        /**
         * @return void
         */
        public static function add_packaging_field()
        {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            $result = self::boxo_available_for_request();
            if (is_string($result['message'])) {
                $message_safe = esc_js($result['message']);
                echo <<<HTML
                <script>console.info('[BOXO Return] $message_safe')</script>
                HTML;
            }
            if (!$result['available']) {
                return;
            }

            $title_html_safe = esc_html__('Shipping packaging', 'boxo-return');
            $title_attr_safe = esc_attr__('Shipping packaging', 'boxo-return');

            $inputs = Boxo_Options::selection_mode() === Boxo_Options::SELECTION_MODE_FORCE_REUSABLE ?
                self::inputs_force_reusable()
                : self::inputs_regular();

            // Based on the HTML for standard shipping inputs in WooCommerce.
            echo <<<HTML
            <tr id="boxo_container" class="woocommerce-shipping-totals shipping">
                <th class="boxo_header">$title_html_safe</th>
                <td data-title="$title_attr_safe">
                    $inputs
                </td>
            </tr>
            HTML;
        }

        /**
         * @return string
         */
        private static function inputs_regular()
        {
            // Persist current selection or use default.
            $selected = self::get_selected_packaging();
            $checked = is_string($selected) ? $selected : Boxo_Options::default_packaging();

            $reusable_attr_safe = esc_attr(Boxo_Constants::PACKAGING_REUSABLE);
            $disposable_attr_safe = esc_attr(Boxo_Constants::PACKAGING_DISPOSABLE);
            $reusable_label_safe = self::reusable_label_safe();
            $disposable_safe = esc_html__('Single-use', 'boxo-return');
            $disposable_fee_formatted_safe = Boxo_Options::disposable_fee_enabled()
                ? esc_html('+ €' . number_format(Boxo_Options::disposable_fee_cents() / 100, 2, ',', '.'))
                : '';
            $reusable_checked_attr_safe = $checked === Boxo_Constants::PACKAGING_REUSABLE ? 'checked' : '';
            $disposable_checked_attr_safe = $checked === Boxo_Constants::PACKAGING_DISPOSABLE ? 'checked' : '';

            return <<<HTML
            <ul id="shipping_method" class="woocommerce-shipping-methods">
                <li class="boxo_list-item-reusable">
                    <input 
                        id="boxo_packaging-reusable" 
                        name="boxo_packaging" 
                        class="shipping_method" 
                        type="radio" 
                        value="$reusable_attr_safe" 
                        $reusable_checked_attr_safe
                    />
                    <label for="boxo_packaging-reusable">
                        $reusable_label_safe
                    </label>
                </li>
                <li>
                    <input 
                        id="boxo_packaging-disposable" 
                        name="boxo_packaging" 
                        class="shipping_method" 
                        type="radio" 
                        value="$disposable_attr_safe" 
                        $disposable_checked_attr_safe
                    />
                    <label for="boxo_packaging-disposable">                 
                        $disposable_safe
                        $disposable_fee_formatted_safe
                    </label>
                </li>
            </ul>
            HTML;
        }

        /**
         * @return string
         */
        private static function inputs_force_reusable()
        {
            $reusable_label_safe = self::reusable_label_safe();
            $reusable_attr_safe = esc_attr(Boxo_Constants::PACKAGING_REUSABLE);

            return <<<HTML
            $reusable_label_safe
            <input name="boxo_packaging" value="$reusable_attr_safe" hidden />
            HTML;
        }

        /**
         * @return string
         */
        private static function reusable_label_safe()
        {
            $heart_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/heart.svg');
            $reusable_safe = esc_html__('Reusable (deposit)', 'boxo-return');
            $info_url_option = Boxo_Options::info_url();
            $info_url_safe = esc_url($info_url_option !== '' ? $info_url_option : self::DEFAULT_INFO_URL);
            $info_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/info.svg');
            $info_safe = sprintf(esc_html__('Together we reduce packaging waste. Thanks for your help! Easy return nearby, get your €%s deposit back directly.', 'boxo-return'), number_format(Boxo_Options::deposit_cents() / 100, 2, ',', '.'), );
            $info_return_point_url_safe = esc_url(self::RETURN_POINT_URL);
            $info_return_point_safe = esc_html__('Find a BOXO return point.', 'boxo-return');

            return <<<HTML
            <span class="boxo_option-icon">$heart_icon_safe</span> 
            $reusable_safe
            <span class="boxo_info-container">
                <a href="$info_url_safe" target="_blank">
                    <span class="boxo_info-icon">$info_icon_safe</span>
                </a>
                <span class="boxo_info-tooltip">
                    $info_safe <a href="$info_return_point_url_safe" target="_blank">$info_return_point_safe</a>
                </span>
            </span>
            HTML;
        }

        /**
         * @return void
         */
        public static function calculate_fees()
        {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            // If Boxo is not available for postal code, do not add any fees.
            if (!self::boxo_available_for_request()['available']) {
                return;
            }

            $selected = self::get_selected_packaging();
            $packaging = is_string($selected)
                ? $selected
                : Boxo_Options::default_packaging();

            if ($packaging === Boxo_Constants::PACKAGING_REUSABLE) {
                WC()->cart->add_fee(
                    __('Deposit', 'boxo-return'),
                    Boxo_Options::deposit_cents() / 100,
                    false // Deposit is not taxable.
                );
                return;
            }

            if (Boxo_Options::disposable_fee_enabled()) {
                $feeInclTax = Boxo_Options::disposable_fee_cents() / 100;
                $rates = WC_Tax::get_rates('');
                $tax = array_sum(WC_Tax::calc_inclusive_tax($feeInclTax, $rates));
                $feeExclTax = $feeInclTax - $tax;
                WC()->cart->add_fee(
                    __('Single-use packaging', 'boxo-return'),
                    $feeExclTax,
                    true // Disposable fee is taxable.
                );
            }
        }

        /**
         * @param mixed $order_id
         * @return void
         */
        public static function update_order_meta($order_id)
        {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            $order = wc_get_order($order_id);
            if (is_bool($order)) {
                return;
            }

            $selected = self::get_selected_packaging();
            $packaging = self::boxo_available_for_request()['available'] && is_string($selected)
                ? sanitize_text_field($selected)
                : Boxo_Constants::PACKAGING_DISPOSABLE;
            $order->update_meta_data('boxo_packaging', $packaging);
            $order->save_meta_data();
        }

        /**
         * @return bool
         */
        public static function should_load()
        {
            // Only load on the actual checkout page, not on the order received page.
            return is_checkout() && !is_wc_endpoint_url('order-received');
        }

        /**
         * @var array{available: bool, message: string|null}|null
         */
        private static $boxo_available_for_request_cache = null;

        /**
         * Check the availability of BOXO for the current customer and cart.
         * Results are cached per incoming request.
         * @return array{available: bool, message: string|null}
         */
        private static function boxo_available_for_request()
        {
            if (is_array(self::$boxo_available_for_request_cache)) {
                return self::$boxo_available_for_request_cache;
            }
            $res = self::boxo_available_for_request_inner();
            self::$boxo_available_for_request_cache = $res;
            return $res;
        }

        /**
         * @return array{available: bool, message: string|null}
         */
        private static function boxo_available_for_request_inner()
        {
            // WooCommerce handles choice between billing/shipping address internally:
            // if only billing address is supplied, this will be used as shipping address.
            $customer = WC()->customer;
            $postal_code_raw = $customer->get_shipping_postcode();
            $country = $customer->get_shipping_country();

            // Parse postal code.
            ['valid' => $valid, 'postal_code' => $postal_code] = Boxo_Postal_Code::parse($postal_code_raw);
            if (!$valid || !is_string($postal_code)) {
                return [
                    'available' => false,
                    'message' => null,
                ];
            }

            // Check whether local pickup is selected.
            $local_pickup = false;
            $shipping_methods = WC()->session->get('chosen_shipping_methods');
            if (is_array($shipping_methods)) {
                foreach ($shipping_methods as $method) {
                    if (is_string($method) && strpos($method, 'local_pickup') === 0) {
                        $local_pickup = true;
                        break;
                    }
                }
            }

            // Map cart products.
            $cart_products = [];
            foreach (WC()->cart->get_cart_contents() as $item) {
                if (!is_array($item) || !isset($item['product_id']) || !is_int($item['product_id']) ||
                    !isset($item['data']) || !($item['data'] instanceof WC_Product_Simple)) {
                    continue;
                }
                $category_ids = array_filter(
                    $item['data']->get_category_ids(),
                    function ($id) {
                        return is_int($id);
                    }
                );
                array_push($cart_products, [
                    'id' => $item['product_id'],
                    'category_ids' => $category_ids,
                ]);
            }

            // Map included/excluded category IDs.
            $category_allow_mode = Boxo_Options::category_allow_mode();
            $category_allow_mode_ids = [];
            switch ($category_allow_mode) {
                case Boxo_Constants::CATEGORY_ALLOW_MODE_ALL_EXCEPT_EXCLUDED:
                    $category_allow_mode_ids = array_map(
                        function ($str) {
                            return intval($str);
                        },
                        explode(',', Boxo_Options::excluded_category_ids())
                    );
                    break;
                case Boxo_Constants::CATEGORY_ALLOW_MODE_INCLUDED_ONLY:
                    $category_allow_mode_ids = array_map(
                        function ($str) {
                            return intval($str);
                        },
                        explode(',', Boxo_Options::included_category_ids())
                    );
                    break;
            }

            // Map included/excluded product IDs.
            $product_allow_mode = Boxo_Options::product_allow_mode();
            $product_allow_mode_ids = [];
            switch ($product_allow_mode) {
                case Boxo_Constants::PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED:
                    $product_allow_mode_ids = array_map(
                        function ($str) {
                            return intval($str);
                        },
                        explode(',', Boxo_Options::excluded_product_ids())
                    );
                    break;
                case Boxo_Constants::PRODUCT_ALLOW_MODE_INCLUDED_ONLY:
                    $product_allow_mode_ids = array_map(
                        function ($str) {
                            return intval($str);
                        },
                        explode(',', Boxo_Options::included_product_ids())
                    );
                    break;
            }

            // Check order eligibility.
            ['eligible' => $eligible, 'reason' => $reason] = Boxo_Eligible::eligible([
                'local_pickup' => $local_pickup,
                'country' => $country,
                'cart_limit' => Boxo_Options::cart_limit_enabled() ? Boxo_Options::cart_limit() : null,
                'cart_contents_count' => WC()->cart->get_cart_contents_count(),
                'category_allow_mode' => $category_allow_mode,
                'category_allow_mode_ids' => $category_allow_mode_ids,
                'product_allow_mode' => $product_allow_mode,
                'product_allow_mode_ids' => $product_allow_mode_ids,
                'cart_products' => $cart_products,
            ]);
            if (!$eligible) {
                return [
                    'available' => false,
                    'message' => $reason,
                ];
            }

            // Check availability at postal code.
            ['success' => $success, 'available' => $available, 'cached' => $cached] =
                Boxo_Return_Api::service_available($postal_code);
            if (!$success) {
                return [
                    'available' => false,
                    'message' => 'Internal server error',
                ];
            }
            $message = $available === true ? 'Available' : 'Not available at postal code';
            return [
                'available' => $available === true ? true : false,
                'message' => $cached ? $message . ' (cached)' : $message,
            ];
        }

        /**
         * @return string|null
         */
        private static function get_selected_packaging()
        {
            // In AJAX requests in standard woocommerce checkouts, the selected packaging
            // will be inside the post_data field.
            if (isset($_POST['post_data']) && is_string($_POST['post_data'])) {
                $post_data = [];
                parse_str($_POST['post_data'], $post_data);
                if (isset($post_data['boxo_packaging']) && is_string($post_data['boxo_packaging'])) {
                    return $post_data['boxo_packaging'];
                }
            }

            // In custom woocommerce checkouts the value is added to $_POST by our script.
            // Also, in non-AJAX requests (eg. checkout submit) the value will be in $_POST.
            if (isset($_POST['boxo_packaging']) && is_string($_POST['boxo_packaging'])) {
                return $_POST['boxo_packaging'];
            }
            return null;
        }
    }
}
