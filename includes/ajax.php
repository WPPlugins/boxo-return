<?php
if (!class_exists('Boxo_Ajax')) {
    class Boxo_Ajax {
        private const MAX_ITEMS = 100;

        /**
         * Searches for WooCommerce products.
         * 
         * Required params: 
         * - nonce
         * 
         * Optional params:
         * - keyword: the keyword to search for. If not supplied, all products (within the page limit) will be returned.
         * - skip: a comma-separated list of product IDs that should be skipped.
         */
        public static function handle_product_search() {
            // Check nonce.
            check_ajax_referer('boxo');

            $keyword = $_GET['keyword'];
            $skip = $_GET['skip'];

            global $wpdb;
            $skip_ids = explode(',', $skip);
            $skip_ids_safe = implode(",", array_map(fn($id) => esc_sql($id), $skip_ids));
            $query = "SELECT ID FROM {$wpdb->prefix}posts
                        WHERE post_type = 'product'"
                . ($skip_ids_safe ? " AND ID NOT IN ($skip_ids_safe)" : "") .
                " AND post_status != 'trash'
                        AND post_status != 'auto-draft'
                        AND post_title LIKE %s
                        ORDER BY post_title ASC
                        LIMIT %d";
            $rows = $wpdb->get_results($wpdb->prepare(
                $query,
                // If keyword is empty, the first items are returned.
                '%' . $keyword . '%',
                self::MAX_ITEMS
            ), ARRAY_A);

            $products = array_map(function ($row) {
                $product = wc_get_product($row['ID']);
                return [
                    'id' => $product->get_id(),
                    'title' => $product->get_title(),
                    'image' => wp_get_attachment_image_src(
                        $product->get_image_id(),
                        [30, 30],
                    )[0],
                ];
            }, $rows);

            wp_send_json($products);
            wp_die();
        }
    }
}

add_action('wp_ajax_boxo_product_search', 'Boxo_Ajax::handle_product_search');
