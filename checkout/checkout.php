<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

// Add Boxo features to checkout page after WooCommerce has loaded.
add_action('woocommerce_init', 'Boxo_Checkout::init', 10);

if (!class_exists('Boxo_Checkout')) {
    class Boxo_Checkout {
        private const DEFAULT_INFO_URL = 'https://www.boxo.nu';

        public static function init() {
            // Add css and javascript.
            add_action('wp_enqueue_scripts', 'Boxo_Checkout::enqueue_scripts');

            // Add plugin data: add to head to prevent possible interference from checkout page customizations.
            add_action('wp_head', 'Boxo_Checkout::add_plugin_data');

            // Add packaging field.
            switch (Boxo_Options::picker_position()) {
                case Boxo_Options::PICKER_POSITION_BEFORE_SHIPPING:
                    add_action('woocommerce_review_order_before_shipping', 'Boxo_Checkout::add_packaging_field_before_shipping');
                    break;
                case Boxo_Options::PICKER_POSITION_AFTER_ORDER_NOTES:
                    add_action('woocommerce_after_order_notes', 'Boxo_Checkout::add_packaging_field_after_order_notes');
                    break;
            }

            // Add deposit or disposable fee to total price. 
            add_action('woocommerce_cart_calculate_fees', 'Boxo_Checkout::calculate_fees');

            // Validate packaging field on submit.
            add_action('woocommerce_checkout_process', 'Boxo_Checkout::validate_packaging_field');

            // Add packaging field to order meta.
            add_action('woocommerce_checkout_update_order_meta', 'Boxo_Checkout::update_order_meta');
        }

        public static function enqueue_scripts() {
            if (!Boxo_Checkout::should_load()) {
                return;
            }
            wp_enqueue_style('boxo_checkout', plugins_url('boxo-checkout.css', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
            wp_enqueue_script_module('boxo_checkout', plugins_url('boxo-checkout.js', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
        }

        public static function add_plugin_data() {
            $boxo_version_safe = BOXO_RETURN_PLUGIN_VERSION;
            $boxo_available_url_safe = esc_url(rest_url('boxo/available'));
            $cart_products_safe = esc_attr(implode(',', array_map(fn($item) => $item['product_id'], WC()->cart->cart_contents)));
            $cart_item_count_safe = esc_attr(WC()->cart->get_cart_contents_count());
            $shop_country_safe = esc_attr(WC()->countries->get_base_country());
            echo <<<HTML
            <script>
                window.BoxoReturn = {
                    boxoVersion: "$boxo_version_safe",
                    boxoAvailableUrl: "$boxo_available_url_safe",
                    cartProducts: "$cart_products_safe",
                    cartItemCount: "$cart_item_count_safe",
                    shopCountry: "$shop_country_safe",
                }
            </script>
            HTML;
        }

        public static function add_packaging_field_before_shipping() {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            $field_strings_safe = self::packaging_field_strings_safe();
            $reusable_label_safe = self::reusable_label_safe();
            $disposable_label_safe = self::disposable_label_safe();

            $force_reusable_inputs = <<<HTML
            $reusable_label_safe
            <input name="boxo_packaging" value="$field_strings_safe[reusable_attr]" hidden />
            HTML;

            $regular_inputs = <<<HTML
            <ul id="shipping_method" class="woocommerce-shipping-methods">
                <li>
                    <input 
                        id="boxo_packaging-reusable" 
                        name="boxo_packaging" 
                        class="shipping_method" 
                        type="radio" 
                        value="$field_strings_safe[reusable_attr]" 
                        $field_strings_safe[reusable_checked_attr]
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
                        value="$field_strings_safe[disposable_attr]" 
                        $field_strings_safe[disposable_checked_attr]
                    />
                    <label for="boxo_packaging-disposable">
                        $disposable_label_safe
                    </label>
                </li>
            </ul>
            HTML;

            $inputs = Boxo_Options::selection_mode() === Boxo_Options::SELECTION_MODE_FORCE_REUSABLE ?
                $force_reusable_inputs
                : $regular_inputs;

            // Based on the HTML for standard shipping inputs in WooCommerce.
            // A hidden input shows whether Boxo is available so that validation can run accordingly.
            echo <<<HTML
            <tr id="boxo_container" class="woocommerce-shipping-totals shipping">
                <th class="boxo_bs-header">$field_strings_safe[title_html]</th>
                <td data-title="$field_strings_safe[title_attr]">
                    <div id="boxo_inputs-container"></div>
                    <template id="boxo_inputs-template">
                        <input type="hidden" name="boxo_available" value="true">
                        $inputs
                    </template>
                </td>
            </tr>
            HTML;
        }

        public static function add_packaging_field_after_order_notes() {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            $field_strings_safe = self::packaging_field_strings_safe();
            $reusable_label_safe = self::reusable_label_safe();
            $disposable_label_safe = self::disposable_label_safe();

            $force_reusable_inputs = <<<HTML
            $reusable_label_safe
            <input name="boxo_packaging" value="$field_strings_safe[reusable_attr]" hidden />
            HTML;

            $regular_inputs = <<<HTML
            <span class="woocommerce-input-wrapper">
                <input 
                    id="boxo_packaging-reusable"
                    name="boxo_packaging" 
                    class="input-radio boxo_aon-input" 
                    type="radio" 
                    value="$field_strings_safe[reusable_attr]" 
                    $field_strings_safe[reusable_checked_attr] 
                >
                <label for="boxo_packaging-reusable" class="radio boxo_aon-label">
                    $reusable_label_safe
                </label>
                <input 
                    id="boxo_packaging-disposable" 
                    name="boxo_packaging" 
                    class="input-radio boxo_aon-input" 
                    type="radio" 
                    value="$field_strings_safe[disposable_attr]" 
                    $field_strings_safe[disposable_checked_attr] 
                >
                <label for="boxo_packaging-disposable" class="radio boxo_aon-label">
                    $disposable_label_safe
                </label>
            </span>
            HTML;

            $inputs = Boxo_Options::selection_mode() === Boxo_Options::SELECTION_MODE_FORCE_REUSABLE ?
                $force_reusable_inputs
                : $regular_inputs;

            // Based on the output of woocommerce_form_field().
            // A hidden input shows whether Boxo is available so that validation can run accordingly.
            echo <<<HTML
            <div id="boxo_container" class="woocommerce-additional-fields__field-wrapper">
                <p class="form-row form-row-wide validate-required" id="boxo_packaging_field" data-priority="">
                    <label for="boxo_packaging_val1" class="">$field_strings_safe[title_html]
                        <abbr class="required" title="required">*</abbr>
                    </label>
                    <span id="boxo_inputs-container"></span>
                    <template id="boxo_inputs-template">
                        <input type="hidden" name="boxo_available" value="true">
                        $inputs
                    </template>
                </p>
            </div>
            HTML;
        }

        private static function packaging_field_strings_safe() {
            return [
                'reusable_checked_attr' => esc_attr(Boxo_Options::default_packaging() === Boxo_Constants::PACKAGING_REUSABLE ? 'checked' : ''),
                'disposable_checked_attr' => esc_attr(Boxo_Options::default_packaging() === Boxo_Constants::PACKAGING_DISPOSABLE ? 'checked' : ''),
                'reusable_attr' => esc_attr(Boxo_Constants::PACKAGING_REUSABLE),
                'disposable_attr' => esc_attr(Boxo_Constants::PACKAGING_DISPOSABLE),
                'title_html' => esc_html__('Packaging', 'boxo-return'),
                'title_attr' => esc_attr__('Packaging', 'boxo-return'),
            ];
        }

        private static function reusable_label_safe() {
            $heart_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/heart.svg');
            $reusable_safe = esc_html__('Reusable (deposit)', 'boxo-return');
            $info_url_safe = esc_url(Boxo_Options::info_url() ?: self::DEFAULT_INFO_URL);
            $info_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/info.svg');
            $info_safe = sprintf(esc_html__('Nice, there is a return point near you! Return the packaging at a return point to get your deposit (€%s) back right away. Click for more information.', 'boxo-return'), number_format(Boxo_Options::deposit_cents() / 100, 2, ',', '.'));

            return <<<HTML
            <span class="boxo_option-icon">$heart_icon_safe</span> 
            $reusable_safe
            <a class="boxo_info-container" href="$info_url_safe" target="_blank">
                <span class="boxo_info-icon">$info_icon_safe</span>
                <span class="boxo_info-tooltip">$info_safe</span>
            </a>
            HTML;
        }

        private static function disposable_label_safe() {
            $disposable_fee_formatted_safe = Boxo_Options::disposable_fee_enabled() ? esc_html('+ €' . number_format(Boxo_Options::disposable_fee_cents() / 100, 2, ',', '.')) : '';
            $trash_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/trash.svg');
            $disposable_safe = esc_html__('Disposable', 'boxo-return');

            return <<<HTML
            <span class="boxo_option-icon">$trash_icon_safe</span>
            $disposable_safe
            $disposable_fee_formatted_safe
            HTML;
        }

        public static function calculate_fees() {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            if (!$_POST) {
                // TEMP log:
                Boxo_Browser_Logger::log("No post");
                return;
            }

            // TEMP log:
            Boxo_Browser_Logger::log("Calculating fees");

            if (isset($_POST['post_data'])) {
                parse_str($_POST['post_data'], $post_data);
            } else {
                // Fallback for final checkout (non-AJAX).
                $post_data = $_POST;
            }

            // If Boxo is not available for postal code, do not add any fees.
            if (!isset($post_data['boxo_packaging'])) {
                // TEMP log:
                Boxo_Browser_Logger::log("Packaging not set");

                return;
            }

            if ($post_data['boxo_packaging'] === Boxo_Constants::PACKAGING_REUSABLE) {
                // TEMP log:
                Boxo_Browser_Logger::log("Adding deposit");

                WC()->cart->add_fee(
                    __('Deposit', 'boxo-return'),
                    Boxo_Options::deposit_cents() / 100,
                    false // Deposit is not taxable.
                );
                return;
            }
            if (Boxo_Options::disposable_fee_enabled()) {
                // TEMP log:
                Boxo_Browser_Logger::log("Adding disposable fee");

                $feeInclTax = Boxo_Options::disposable_fee_cents() / 100;
                $rates = WC_Tax::get_rates('');
                $tax = array_sum(WC_Tax::calc_inclusive_tax($feeInclTax, $rates));
                $feeExclTax = $feeInclTax - $tax;
                WC()->cart->add_fee(
                    __('Disposable packaging', 'boxo-return'),
                    $feeExclTax,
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
                // Fallback for final checkout (non-AJAX).
                $post_data = $_POST;
            }

            $boxo_available = isset($post_data['boxo_available']) && $post_data['boxo_available'] === "true";
            if (!$boxo_available) {
                return;
            }

            if (!isset($post_data['boxo_packaging'])) {
                wc_add_notice(esc_html__('Select a packaging option.', 'boxo-return'), 'error');
            }
        }

        public static function update_order_meta($order_id) {
            if (!Boxo_Checkout::should_load()) {
                return;
            }

            $order = wc_get_order($order_id);
            $boxo_available = !empty($_POST['boxo_packaging']);
            $boxo_packaging = $boxo_available ? sanitize_text_field($_POST['boxo_packaging']) : Boxo_Constants::PACKAGING_DISPOSABLE;
            $order->update_meta_data('boxo_packaging', $boxo_packaging);
            $order->save_meta_data();
        }

        public static function should_load() {
            // Only load on the actual checkout page, not on the order received page.
            return is_checkout() && !is_wc_endpoint_url('order-received');
        }
    }
}
