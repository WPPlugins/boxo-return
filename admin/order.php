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
            $packaging = $order->get_meta('boxo_packaging', true);
            $title_safe = esc_html__('Packaging', 'boxo-return');

            if (
                $packaging === 'reusable'
                || $packaging === 'true' // Added for backwards compatibility, can be removed at a later moment.
            ) {
                $heart_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/heart.svg');
                $packaging_safe = esc_html__('Reusable packaging', 'boxo-return');
                echo <<<HTML
                <h3>$title_safe</h3><br>
                <div class="boxo_packaging-info">
                    <span class="boxo_packaging-icon">$heart_icon_safe</span> 
                    $packaging_safe
                </div>
                HTML;
                return;
            }

            if (
                $packaging === 'disposable'
                || $packaging === 'false' // Added for backwards compatibility, can be removed at a later moment.
            ) {
                $packaging_safe = esc_html__('Disposable packaging', 'boxo-return');
                echo <<<HTML
                <h3>$title_safe</h3><br>
                $packaging_safe 
                HTML;
                return;
            }

            // If the order was placed when BOXO Return was not active, do not echo anything.
        }
    }
}
