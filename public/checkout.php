<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
    exit;
}

// Add Boxo features to checkout page after WooCommerce has loaded
add_action('plugins_loaded', 'Boxo_Checkout::init', 10);

if (!class_exists('Boxo_Checkout')) {
    class Boxo_Checkout {
        public static function init() {
            // Add styles
            add_action('wp_head', 'Boxo_Checkout::add_styles');

            // Add javascript
            add_action('wp_enqueue_scripts', 'Boxo_Checkout::enqueue_scripts');

            // Add packaging field
            add_action('woocommerce_before_order_notes', 'Boxo_Checkout::add_packaging_field');

            // Add deposit to total price 
            add_action('woocommerce_cart_calculate_fees', 'Boxo_Checkout::add_deposit_fee');

            // Validate packaging field on submit 
            add_action('woocommerce_checkout_process', 'Boxo_Checkout::validate_packaging_field');

            // Add packaging field to order meta
            add_action('woocommerce_checkout_update_order_meta', 'Boxo_Checkout::update_order_meta');
        }

        public static function add_styles() {
            if (!is_checkout()) {
                return;
            } ?>
            <style>
                #boxo_packaging_field {
                    display: none;
                }

                #boxo_packaging_field[data-visible] {
                    display: block;
                }

                /* Align radio buttons next to labels (not aligned by default in WooCommerce) */
                #boxo_packaging_field .input-radio {
                    float: left;
                    margin: 8px 10px 0px 5px;
                }
            </style>
<?php
        }

        public static function enqueue_scripts() {
            if (!is_checkout()) {
                return;
            }

            wp_enqueue_script_module('boxo_checkout', plugins_url('checkout.js', __FILE__));
        }

        public static function add_packaging_field() {
            if (!is_checkout()) {
                return;
            }

            $deposit_formatted = '€' . number_format(Boxo_Options::deposit_cents() / 100, 2, ',', '.');
            // The standard WooCommerce radio buttons are being used, but they might not align well in certain themes.
            // In that case it might be necessary to add custom html instead of calling woocommerce_form_field. 
            woocommerce_form_field('boxo_packaging', [
                'type'  => 'radio',
                'class' => 'form-row-wide update_totals_on_change',
                'label' => htmlspecialchars("Kies je verpakking"),
                'options' => [
                    'true' => "Herbruikbare verzendverpakking ($deposit_formatted statiegeld)",
                    'false' => 'Reguliere verzendverpakking'
                ],
                'required' => true, // Only shows required indicator, does not actually make the field required
            ], WC()->checkout->get_value('boxo_packaging'));
        }

        public static function add_deposit_fee() {
            if (!is_checkout() || !$_POST) {
                return;
            }

            if (isset($_POST['post_data'])) {
                parse_str($_POST['post_data'], $post_data);
            } else {
                // Fallback for final checkout (non-ajax)
                $post_data = $_POST;
            }

            if (isset($post_data['boxo_packaging']) && $post_data['boxo_packaging'] == 'true') {
                WC()->cart->add_fee('Statiegeld (verzendverpakking)', Boxo_Options::deposit_cents() / 100);
            }
        }

        public static function validate_packaging_field() {
            if (!is_checkout()) {
                return;
            }
            if (!$_POST['boxo_packaging']) {
                wc_add_notice(esc_html__('Selecteer een verzendverpakking.'), 'error');
            }
        }

        public static function update_order_meta($order_id) {
            if (!is_checkout()) {
                return;
            }
            if (!empty($_POST['boxo_packaging'])) {
                $order = wc_get_order($order_id);
                $order->update_meta_data('boxo_packaging', sanitize_text_field($_POST['boxo_packaging']));
                $order->save_meta_data();
            }
        }
    }
}
