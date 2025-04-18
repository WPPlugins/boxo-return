<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_Api')) {
    class Boxo_Api {
        private $boxo_return_base_url;

        public function __construct($boxo_return_base_url) {
            $this->boxo_return_base_url = $boxo_return_base_url;
        }

        public function add_boxo_available_endpoint() {
            register_rest_route('boxo', '/available', array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'handle_boxo_available'],
                'permission_callback' => [$this, 'has_permission'],
            ));
        }

        /**
         * Checks whether Boxo is available for the current order.
         * 
         * Checks whether: 
         * - Cart contents allows Boxo;
         * - Service is available for the submitted postal code.
         * 
         * Cart content is checked here rather than while rendering the checkout page, because upsell might be added during checkout,
         * changing the contents of the cart.
         */
        public function handle_boxo_available($req) {
            function successResponse($available, $reason) {
                $res = rest_ensure_response([
                    'available' => $available,
                    'reason' => $reason,
                ]);
                $res->set_status(200);
                $res->set_headers(['Cache-Control' => 'no-store']);
                return $res;
            }
            function errorResponse($status, $message) {
                $res = rest_ensure_response([
                    'error' => $message
                ]);
                $res->set_status($status);
                return $res;
            }

            $postal_code = $req['postal_code'];
            if (!$postal_code) {
                wc_get_logger()->error(
                    "Missing query param: postal_code",
                    array('source' => 'boxo-return')
                );
                return errorResponse(400, 'Missing query param: postal_code');
            }

            $log_info = fn($message) =>
            wc_get_logger()->info(
                "[$postal_code] $message",
                array('source' => 'boxo-return'),
            );
            $log_error = fn($message) =>
            wc_get_logger()->error(
                "[$postal_code] $message",
                array('source' => 'boxo-return'),
            );

            $products = $req['products'];
            if (!$products) {
                $log_error("Missing query param: products");
                return errorResponse(400, 'Missing query param: products');
            }

            $item_count = $req['item_count'];
            if (!$item_count) {
                $log_error("Missing query param: item_count");
                return errorResponse(400, 'Missing query param: item_count');
            }

            if (Boxo_Options::cart_limit_enabled() && $item_count > Boxo_Options::cart_limit()) {
                $reason = 'Item count exceeds cart limit';
                $log_info($reason);
                return successResponse(false, $reason);
            }

            $allow_mode = Boxo_Options::product_allow_mode();
            if ($allow_mode === Boxo_Options::PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED) {
                $excluded = explode(',', Boxo_Options::excluded_product_ids());
                $productIds = explode(',', $products);
                foreach ($productIds as $id) {
                    if (in_array($id, $excluded)) {
                        $reason = 'Product not allowed: ' . $id;
                        $log_info($reason);
                        return successResponse(false, $reason);
                    }
                }
            }
            if ($allow_mode === Boxo_Options::PRODUCT_ALLOW_MODE_INCLUDED_ONLY) {
                $included = explode(',', Boxo_Options::included_product_ids());
                $productIds = explode(',', $products);
                foreach ($productIds as $id) {
                    if (!in_array($id, $included)) {
                        $reason = 'Product not allowed: ' . $id;
                        $log_info($reason);
                        return successResponse(false, $reason);
                    }
                }
            }

            if (!preg_match('/^\d{4}[a-z,A-Z]{2}$/', $postal_code)) {
                $log_error('Invalid postal code');
                return errorResponse(400, 'Invalid postal code');
            }

            $url = $this->boxo_return_base_url . "/service-available/$postal_code";
            $boxo_res = wp_remote_get($url, ['headers' => ['X-Api-Key' => Boxo_Options::api_key()]]);

            if (is_wp_error($boxo_res)) {
                $log_error('wp_remote_get error: ' . wp_json_encode($boxo_res->errors));
                return errorResponse(500, 'Internal server error');
            }

            if ($boxo_res['response']['code'] !== 200) {
                $log_error(implode(" ", [
                    'Error:',
                    $url,
                    $boxo_res['response']['code'],
                    $boxo_res['response']['message'],
                    'Response:',
                    wp_json_encode($boxo_res)
                ]));
                return errorResponse(500, 'Internal server error');
            };

            $body = json_decode(wp_remote_retrieve_body($boxo_res));
            $available = $body->available;
            if (!is_bool($available)) {
                $log_error('Unexpected response: ' . wp_json_encode($boxo_res));
                return errorResponse(500, 'Internal server error');
            }

            if ($available) {
                $log_info('Available');
                return successResponse(true, '');
            }
            $log_info('Not available');
            return successResponse(false, 'Not available at postal code');
        }

        public function has_permission() {
            return true;
        }
    }
}

// BOXO Return base url can be overwritten when using wp-env.
$boxo_api = new Boxo_Api(defined('BOXO_RETURN_BASE_URL') ? BOXO_RETURN_BASE_URL : 'https://api.boxo.nu');

// Add API endpoint.
add_action('rest_api_init', [$boxo_api, 'add_boxo_available_endpoint']);
