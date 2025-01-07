<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
    exit;
}

// Add Boxo features to checkout page after WooCommerce has loaded
add_action('plugins_loaded', 'Boxo_Checkout::init', 10);

if (!class_exists('Boxo_Checkout')) {
    class Boxo_Checkout {
        private const DEFAULT_INFO_URL = 'https://www.boxo.nu';

        public static function init() {
            // Add css and javascript
            add_action('wp_enqueue_scripts', 'Boxo_Checkout::enqueue_scripts');

            // Add packaging field
            add_action('woocommerce_review_order_before_shipping', 'Boxo_Checkout::add_packaging_field');

            // Add deposit or disposable fee to total price 
            add_action('woocommerce_cart_calculate_fees', 'Boxo_Checkout::calculate_fees');

            // Validate packaging field on submit 
            add_action('woocommerce_checkout_process', 'Boxo_Checkout::validate_packaging_field');

            // Add packaging field to order meta
            add_action('woocommerce_checkout_update_order_meta', 'Boxo_Checkout::update_order_meta');
        }

        public static function enqueue_scripts() {
            if (!Boxo_Checkout::should_load()) {
                return;
            }
            wp_enqueue_style('boxo_checkout', plugins_url('checkout.css', __FILE__));
            wp_enqueue_script_module('boxo_checkout', plugins_url('checkout.js', __FILE__));
        }

        public static function add_packaging_field() {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            $boxo_available_url_safe = esc_url(rest_url('boxo/available'));
            $info_url_safe = esc_url(Boxo_Options::info_url() ?: self::DEFAULT_INFO_URL);

            $shop_country_safe = esc_attr(WC()->countries->get_base_country());
            $reusable_checked_attr_safe = esc_attr(Boxo_Options::default_packaging() === 'reusable' ? 'checked' : '');
            $disposable_checked_attr_safe = esc_attr(Boxo_Options::default_packaging() === 'disposable' ? 'checked' : '');

            $heart_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/heart.svg');
            $info_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/info.svg');
            $trash_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/trash.svg');

            $deposit_formatted_safe = esc_html('(€' . number_format(Boxo_Options::deposit_cents() / 100, 2, ',', '.') . ' statiegeld)');
            $disposable_fee_formatted_safe = Boxo_Options::disposable_fee_enabled() ? esc_html('(€' . number_format(Boxo_Options::disposable_fee_cents() / 100, 2, ',', '.') . ')') : '';

            // The HTML for the input elements is based on the HTML for standard shipping inputs in WooCommerce.
            // A hidden input shows whether Boxo is available so that validation can run accordingly.
            echo <<<HTML
            <div id="boxo-data" data-boxo-available-url="$boxo_available_url_safe" data-shop-country="$shop_country_safe" style="display: none;"></div>
            <tr id="boxo_container" class="woocommerce-shipping-totals shipping">
                <th>Verzendverpakking</th>
                <td data-title="Verzendverpakking">
                    <div id="boxo_inputs_container"></div>
                    <template id="boxo_inputs_template">
                        <input type="hidden" name="boxo_available" value="true">
                        <ul id="shipping_method" class="woocommerce-shipping-methods">
                            <li>
                                <input type="radio" name="boxo_packaging" id="boxo_packaging_reusable" value="reusable" class="shipping_method" $reusable_checked_attr_safe />
                                <label for="boxo_packaging_reusable">
                                    Herbruikbaar
                                    <span class="boxo_option_icon">$heart_icon_safe</span> 
                                    $deposit_formatted_safe
                                    <a class="boxo_info_container" href="$info_url_safe" target="_blank">
                                        <span class="boxo_info_icon">$info_icon_safe</span>
                                        <div class="boxo_info_tooltip">
                                            We versturen je bestelling in een herbruikbare verzendverpakking. Lever de verpakking in bij een inleverpunt en ontvang direct je statiegeld terug.
                                            Klik voor meer informatie.
                                        </div>
                                    </a>
                                </label>
                            </li>
                            <li>
                                <input 
                                    type="radio" 
                                    name="boxo_packaging" 
                                    id="boxo_packaging_disposable" 
                                    value="disposable" 
                                    class="shipping_method" 
                                    $disposable_checked_attr_safe 
                                />
                                <label for="boxo_packaging_disposable">
                                    Eenmalig
                                    <span class="boxo_option_icon">$trash_icon_safe</span>
                                    $disposable_fee_formatted_safe
                                </label>
                            </li>
                        </ul>
                    </template>
                </td>
            </tr>
            HTML;
        }

        public static function calculate_fees() {
            if (!Boxo_Checkout::should_load() || !$_POST) {
                return;
            }

            if (isset($_POST['post_data'])) {
                parse_str($_POST['post_data'], $post_data);
            } else {
                // Fallback for final checkout (non-ajax)
                $post_data = $_POST;
            }

            // If Boxo is not available for postal code, do not add any fees.
            if (!isset($post_data['boxo_packaging'])) {
                return;
            }

            if ($post_data['boxo_packaging'] === 'reusable') {
                WC()->cart->add_fee(
                    'Statiegeld',
                    Boxo_Options::deposit_cents() / 100,
                    false // Deposit is not taxable.
                );
                return;
            }
            if (Boxo_Options::disposable_fee_enabled()) {
                WC()->cart->add_fee(
                    'Eenmalige verpakking',
                    Boxo_Options::disposable_fee_cents() / 100,
                    true // Disposable fee is taxable.
                );
            }
        }

        public static function validate_packaging_field() {
            if (!Boxo_Checkout::should_load() || !$_POST) {
                return;
            }

            if (isset($_POST['post_data'])) {
                parse_str($_POST['post_data'], $post_data);
            } else {
                // Fallback for final checkout (non-ajax)
                $post_data = $_POST;
            }

            $boxo_available = isset($post_data['boxo_available']) && $post_data['boxo_available'] === "true";
            if (!$boxo_available) {
                return;
            }

            if (!isset($post_data['boxo_packaging'])) {
                wc_add_notice(esc_html__('Selecteer een verzendverpakking.'), 'error');
            }
        }

        public static function update_order_meta($order_id) {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            $order = wc_get_order($order_id);
            $boxo_available = !empty($_POST['boxo_packaging']);
            $boxo_packaging = $boxo_available ? sanitize_text_field($_POST['boxo_packaging']) : 'disposable';
            $order->update_meta_data('boxo_packaging', $boxo_packaging);
            $order->save_meta_data();
        }

        public static function should_load() {
            // Only load on the actual checkout page, not on the order received page.
            return is_checkout() && !is_wc_endpoint_url('order-received');
        }
    }
}
