<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
    exit;
}

if (!class_exists('Boxo_Checkout')) {
    class Boxo_Checkout {
        public static function add_styles() {
            if (!is_checkout()) {
                return;
            } ?>
            <style>
                #add_boxo_field {
                    display: none;
                }

                #add_boxo_field[data-visible] {
                    display: block;
                }
            </style>
<?php
        }
        public static function add_field() {
            if (!is_checkout()) {
                return;
            }

            $deposit_formatted = '€' . number_format(Boxo_Options::deposit_cents() / 100, 2, ',', '.');
            woocommerce_form_field('add_boxo', [
                'type'  => 'checkbox',
                'class' => 'add_boxo form-row-wide',
                'label' => htmlspecialchars("Verzenden in herbruikbare verzendverpakking ($deposit_formatted statiegeld)")
            ], WC()->checkout->get_value('add_boxo'));
        }
        public static function add_cart_fee() {
            if (!is_checkout() || !$_POST) {
                return;
            }

            if (isset($_POST['post_data'])) {
                parse_str($_POST['post_data'], $post_data);
            } else {
                // Fallback for final checkout (non-ajax)
                $post_data = $_POST;
            }

            if (isset($post_data['add_boxo'])) {
                WC()->cart->add_fee('Statiegeld (verzendverpakking)', Boxo_Options::deposit_cents() / 100);
            }
        }
        public static function enqueue_scripts() {
            if (!is_checkout()) {
                return;
            }

            wp_enqueue_script_module('boxo_checkout', plugins_url('checkout.js', __FILE__));
        }
        public static function init() {
            add_action('woocommerce_checkout_after_customer_details', 'Boxo_Checkout::add_field');
            add_action('wp_head', 'Boxo_Checkout::add_styles');
            add_action('woocommerce_cart_calculate_fees', 'Boxo_Checkout::add_cart_fee');
            add_action('wp_enqueue_scripts', 'Boxo_Checkout::enqueue_scripts');
        }
    }
}

// Load plugin after WooCommerce
add_action('plugins_loaded', 'Boxo_Checkout::init', 10);
