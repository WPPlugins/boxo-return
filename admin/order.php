<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

// Run on admin page init.
add_action('admin_init', 'Boxo_Order::init');

// Add packaging column to admin orders list (HPOS orders).
add_filter('manage_woocommerce_page_wc-orders_columns', 'Boxo_Order::order_list_add_packaging_column');

// Add packaging column to admin orders list (legacy CPT orders).
add_filter('manage_edit-shop_order_columns', 'Boxo_Order::order_list_add_packaging_column');

// Populate packaging column (HPOS orders).
add_action('manage_woocommerce_page_wc-orders_custom_column', 'Boxo_Order::order_list_populate_column_hpos', 10, 2);

// Populate packaging column (legacy CPT orders).
add_action('manage_posts_custom_column', 'Boxo_Order::order_list_populate_column_cpt', 10, 2);

// Add packaging to admin order detail page.
add_action('woocommerce_admin_order_data_after_shipping_address', 'Boxo_Order::order_detail_add_packaging', 10);

// Add packaging to order data so that it can be used in the order preview template.
add_filter('woocommerce_admin_order_preview_get_order_details', 'Boxo_Order::order_preview_add_packaging_data', 10, 2);

// Add packaging to admin order preview.
add_action('woocommerce_admin_order_preview_start', 'Boxo_Order::order_preview_add_packaging', 10);

if (!class_exists('Boxo_Order')) {
    class Boxo_Order
    {
        /**
         * @return void
         */
        public static function init()
        {
            wp_enqueue_style('boxo_order', plugins_url('order.css', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
        }

        /**
         * @param mixed $columns
         * @return mixed
         */
        public static function order_list_add_packaging_column($columns)
        {
            // If filter arg type is incorrect due to external code, just get out of the way and return the arg.
            if (!is_array($columns)) {
                return $columns;
            }
            $columns['boxo_packaging'] = esc_html__('Packaging', 'boxo-return');
            return $columns;
        }

        /**
         * @param mixed $column_name
         * @param mixed $order
         * @return void
         */
        public static function order_list_populate_column_hpos($column_name, $order)
        {
            if ($column_name === 'boxo_packaging' && $order instanceof WC_Order) {
                $packaging = $order->get_meta('boxo_packaging', true);
                if (!is_string($packaging)) {
                    return;
                }
                self::populate_column($packaging);
            }
        }

        /**
         * @param mixed $column_name
         * @param mixed $order_id
         * @return void
         */
        public static function order_list_populate_column_cpt($column_name, $order_id)
        {
            $order = wc_get_order($order_id);
            if (is_bool($order)) {
                return;
            }
            if ($column_name === 'boxo_packaging') {
                $packaging = $order->get_meta('boxo_packaging', true);
                if (!is_string($packaging)) {
                    return;
                }
                self::populate_column($packaging);
            }
        }

        /**
         * @param string $packaging
         * @return void
         */
        public static function populate_column($packaging)
        {
            switch ($packaging) {
                case Boxo_Constants::PACKAGING_REUSABLE:
                    printf(
                        '<mark class="order-status status-processing"><span>%s</span></mark>',
                        esc_html__('Reusable', 'boxo-return')
                    );
                    return;
                case Boxo_Constants::PACKAGING_DISPOSABLE:
                    echo esc_html__('Single-use', 'boxo-return');
                    return;
                default:
                    // If the order was placed when BOXO Return was not active, leave packaging field empty.
                    return;
            }
        }

        /**
         * @param mixed $data
         * @param mixed $order
         * @return mixed
         */
        public static function order_preview_add_packaging_data($data, $order)
        {
            // If filter arg type is incorrect due to external code, just get out of the way and return the arg.
            if (!is_array($data) || !($order instanceof WC_Order)) {
                return $data;
            }
            $packaging = $order->get_meta('boxo_packaging', true);
            if (!is_string($packaging)) {
                return $data;
            }
            $data['boxo_packaging'] = $packaging;
            return $data;
        }

        /**
         * @return void
         */
        public static function order_preview_add_packaging()
        {
            $title_safe = esc_html__('Packaging', 'boxo-return');
            $reusable_safe = esc_html(Boxo_Constants::PACKAGING_REUSABLE);
            $disposable_safe = esc_html(Boxo_Constants::PACKAGING_DISPOSABLE);
            $reusable_label = self::reusable_label();
            $disposable_label = self::disposable_label();

            // Because $order is not available in this function,
            // templating conditionals are used to render the correct label.
            echo <<<HTML
            <div class="wc-order-preview-addresses">
                <div class="wc-order-preview-address">
                    <h2>$title_safe</h2>
                    <# if ( data.boxo_packaging == '$reusable_safe' ) { #>
                        $reusable_label
                    <# } #>
                    <# if ( data.boxo_packaging == '$disposable_safe' ) { #>
                        $disposable_label
                    <# } #>
                </div>
            </div>
            HTML;
        }

        /**
         * @param mixed $order
         * @return void
         */
        public static function order_detail_add_packaging($order)
        {
            if (!($order instanceof WC_Order)) {
                return;
            }
            $packaging = $order->get_meta('boxo_packaging', true);
            $title_safe = esc_html__('Packaging', 'boxo-return');

            $packaging_label = "";
            switch ($packaging) {
                case Boxo_Constants::PACKAGING_REUSABLE:
                    $packaging_label = self::reusable_label();
                    break;
                case Boxo_Constants::PACKAGING_DISPOSABLE:
                    $packaging_label = self::disposable_label();
                    break;
                default:
                    // If the order was placed when BOXO Return was not active, show an empty packaging field.
                    break;
            }

            echo <<<HTML
            <h3>$title_safe</h3><br>
            $packaging_label 
            HTML;
        }

        /**
         * @return string
         */
        private static function reusable_label()
        {
            $heart_icon_safe = file_get_contents(WP_PLUGIN_DIR . '/boxo-return/icons/heart.svg');
            $packaging_safe = esc_html__('Reusable packaging', 'boxo-return');
            return <<<HTML
            <div class="boxo_packaging-info">
                <span class="boxo_packaging-icon">$heart_icon_safe</span> 
                $packaging_safe
            </div>
            HTML;
        }

        /**
         * @return string
         */
        private static function disposable_label()
        {
            return esc_html__('Single-use packaging', 'boxo-return');
        }
    }
}
