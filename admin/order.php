<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
    exit;
}

// Run on order page init
add_action('admin_init', 'Boxo_Order::init');

// Add boxo selection to admin order detail page
add_action('woocommerce_admin_order_data_after_shipping_address', 'Boxo_Order::show_order_meta', 10);

if (!class_exists('Boxo_Order')) {
    class Boxo_Order {
        public static function init() {
            wp_enqueue_style('boxo_order', plugins_url('order.css', __FILE__));
        }

        public static function show_order_meta($order) {
            echo "<h3>Verpakking</h3><br>";
            if ($order->get_meta('boxo_packaging', true)) {
                $heart_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/heart.svg');
                echo <<<HTML
                <div class="boxo_packaging-info">
                    <span class="boxo_packaging-icon">$heart_icon_safe</span> 
                    Herbruikbare verzendverpakking
                </div>
                HTML;
                return;
            }
            echo 'Eenmalige verzendverpakking';
        }
    }
}
