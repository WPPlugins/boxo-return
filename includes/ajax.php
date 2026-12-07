<?php

if (!class_exists('Boxo_Ajax')) {
    class Boxo_Ajax
    {
        private const PAGE_SIZE = 50;

        /**
         * Searches for WooCommerce products.
         *
         * Required params:
         * - nonce
         *
         * Optional params:
         * - keyword: the keyword to search for. If not supplied, all products (within the page limit) will be returned.
         * - cursor: a base64-encoded cursor containing the title and ID of the last fetched product.
         *
         * @return void
         */
        public static function handle_product_search()
        {
            // Check nonce.
            check_ajax_referer('boxo');

            $keyword = isset($_GET['keyword']) && is_string($_GET['keyword']) && $_GET['keyword'] !== ''
                ? $_GET['keyword']
                : null;
            $cursor_raw = isset($_GET['cursor']) && is_string($_GET['cursor']) && $_GET['cursor'] !== ''
                ? $_GET['cursor']
                : null;

            // Default when no cursor is added.
            $cursor = [
                'title' => '',
                'id' => 0,
            ];
            if (is_string($cursor_raw)) {
                $cursor_json = base64_decode($cursor_raw, true);
                if (!is_string($cursor_json)) {
                    wc_get_logger()->error('Invalid $cursor_json input');
                    wp_send_json_error('Internal server error', 500);
                }
                $decoded = json_decode($cursor_json, true);
                if (
                    !is_array($decoded) ||
                    !isset($decoded['title'], $decoded['id']) ||
                    !is_string($decoded['title']) ||
                    !is_int($decoded['id'])
                ) {
                    wc_get_logger()->error('Invalid cursor structure');
                    wp_send_json_error('Internal server error', 500);
                }
                $cursor = [
                    'title' => $decoded['title'],
                    'id' => $decoded['id'],
                ];
            }

            global $wpdb;
            if (!($wpdb instanceof wpdb)) {
                wc_get_logger()->error('Invalid $wpdb');
                wp_send_json_error('Internal server error', 500);
            }

            $query = "SELECT ID FROM {$wpdb->prefix}posts
                WHERE post_type = 'product'
                AND post_status != 'trash'
                AND post_status != 'auto-draft'
                AND post_title LIKE %s
                AND (post_title > %s OR (post_title = %s AND ID > %d))
                ORDER BY post_title ASC, ID asc
                LIMIT %d";
            $rows = $wpdb->get_results($wpdb->prepare(
                // @phpstan-ignore argument.type (Since WordPress 6.2.0, this can be solved nicely with %i, but this solution is not used out of backwards compatibility.)
                $query,
                // If keyword is empty, the first items are returned.
                '%' . $wpdb->esc_like($keyword ?? '') . '%',
                $cursor['title'],
                $cursor['title'],
                $cursor['id'],
                self::PAGE_SIZE,
            ), ARRAY_A);
            if (!is_array($rows)) {
                wc_get_logger()->error('Invalid $rows');
                wp_send_json_error('Internal server error', 500);
            }

            $products = [];
            foreach ($rows as $row) {
                $product = wc_get_product($row['ID']);
                if (!($product instanceof WC_Product)) {
                    continue;
                }
                $image_data = wp_get_attachment_image_src(
                    intval($product->get_image_id()),
                    [30, 30],
                );
                array_push($products, [
                    'id' => $product->get_id(),
                    'title' => $product->get_title(),
                    'image' => is_array($image_data) ? $image_data[0] : null,
                ]);
            }

            $res_cursor = null;
            if (count($products) > 0) {
                $cursor_json = json_encode([
                    'id' => $products[count($products) - 1]['id'],
                    'title' => $products[count($products) - 1]['title'],
                ]);
                if (!is_string($cursor_json)) {
                    wc_get_logger()->error('Invalid $cursor_json');
                    wp_send_json_error('Internal server error', 500);
                }
                $res_cursor = base64_encode($cursor_json);
            }
            wp_send_json([
                'data' => $products,
                'cursor' => $res_cursor,
            ]);
        }
    }
}

add_action('wp_ajax_boxo_product_search', 'Boxo_Ajax::handle_product_search');
