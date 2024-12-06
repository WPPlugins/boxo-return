<?php
if (!class_exists('Boxo_Ajax')) {
    class Boxo_Ajax {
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
            $query_args = array(
                'post_type'      => 'product',
                'post_status'    => ['publish', 'private'],
                // If s is not supplied, the first items are returned.
                's'              => $keyword,
                'posts_per_page' => 10,
            );

            $skip_ids = $_GET['skip'];
            if ($skip_ids) {
                $query_args['post__not_in'] = explode(',', $skip_ids);
            }

            $posts = get_posts($query_args);
            $products = array_map(function ($post) {
                $product = wc_get_product($post->ID);
                return [
                    'id' => $product->get_id(),
                    'title' => $product->get_title(),
                    'image' => wp_get_attachment_image_src(
                        $product->get_image_id(),
                        [30, 30],
                    )[0],
                ];
            }, $posts);

            wp_send_json($products);
            wp_die();
        }
    }
}

add_action('wp_ajax_boxo_product_search', 'Boxo_Ajax::handle_product_search');
