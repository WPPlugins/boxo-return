<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
    exit;
}

// Add Boxo features to checkout page
// Load after WooCommerce
add_action('plugins_loaded', 'Boxo_Checkout::init', 10);

if (!class_exists('Boxo_Checkout')) {
    class Boxo_Checkout {
        public static function init() {
            // Add styles
            add_action('wp_head', 'Boxo_Checkout::add_styles');
            // Add javascript
            add_action('wp_enqueue_scripts', 'Boxo_Checkout::enqueue_scripts');
            // Add boxo field
            add_action('woocommerce_checkout_after_customer_details', 'Boxo_Checkout::add_boxo_field');
            // Add deposit to total price 
            add_action('woocommerce_cart_calculate_fees', 'Boxo_Checkout::add_deposit_fee');
        }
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

                .boxo_container * {
                    box-sizing: border-box;
                }

                /* Option 1: keep style as close to existing styles as possible */
                .boxo_container input[type="radio"].input-radio {
                    float: left;
                    margin: 8px 10px 0px 5px;
                }

                /* Option 2: use a custom style */
                /* .boxo_container input[type="radio"] {
                    display: none;
                }

                .boxo_container label.radio {
                    margin-bottom: 15px;
                    padding: 10px 20px;
                    box-shadow: 0 0 0 2px #06012e;
                }

                input[type="radio"]:checked+label.radio {
                    box-shadow: 0 0 0 3px #01cc9b;
                } */
            </style>
        <?php
        }
        public static function enqueue_scripts() {
            if (!is_checkout()) {
                return;
            }

            wp_enqueue_script_module('boxo_checkout', plugins_url('checkout.js', __FILE__));
        }
        public static function add_boxo_field() {
            if (!is_checkout()) {
                return;
            }

            $deposit_formatted = '€' . number_format(Boxo_Options::deposit_cents() / 100, 2, ',', '.');
        ?>
            <div class="boxo_container">
                <?php
                woocommerce_form_field('add_boxo', [
                    'type'  => 'radio',
                    'class' => 'add_boxo form-row-wide',
                    'label' => htmlspecialchars("Kies je verpakking"),
                    'options' => ['true' => "Herbruikbare verzendverpakking ($deposit_formatted statiegeld)", 'false' => 'Reguliere verzendverpakking'],
                    'required' => true,
                    'custom_attributes' => ['required' => 'true']
                ], WC()->checkout->get_value('add_boxo'));
                ?>
            </div>

<?php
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

            if (isset($post_data['add_boxo']) && $post_data['add_boxo'] == 'true') {
                WC()->cart->add_fee('Statiegeld (verzendverpakking)', Boxo_Options::deposit_cents() / 100);
            }
        }
    }
}
