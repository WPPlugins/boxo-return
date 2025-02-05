<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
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
            $postal_code = $req['postal_code'];
            if (!$postal_code) {
                wc_get_logger()->error(
                    "Missing query param: postal_code",
                    array('source' => 'boxo-return')
                );
                $res = rest_ensure_response('Missing query param: postal_code');
                $res->set_status(400);
                return $res;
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
                $res = rest_ensure_response('Missing query param: products');
                $res->set_status(400);
                return $res;
            }

            $item_count = $req['item_count'];
            if (!$item_count) {
                $log_error("Missing query param: item_count");
                $res = rest_ensure_response('Missing query param: item_count');
                $res->set_status(400);
                return $res;
            }

            if (Boxo_Options::cart_limit_enabled() && $item_count > Boxo_Options::cart_limit()) {
                $log_info('Item count exceeds cart limit.');
                return ['available' => false];
            }

            $allow_mode = Boxo_Options::product_allow_mode();
            if ($allow_mode === Boxo_Options::PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED) {
                $excluded = explode(',', Boxo_Options::excluded_product_ids());
                $productIds = explode(',', $products);
                foreach ($productIds as $id) {
                    if (in_array($id, $excluded)) {
                        $log_info('Product not allowed: ' . $id);
                        return ['available' => false];
                    }
                }
            }
            if ($allow_mode === Boxo_Options::PRODUCT_ALLOW_MODE_INCLUDED_ONLY) {
                $included = explode(',', Boxo_Options::included_product_ids());
                $productIds = explode(',', $products);
                foreach ($productIds as $id) {
                    if (!in_array($id, $included)) {
                        $log_info('Product not allowed: ' . $id);
                        return ['available' => false];
                    }
                }
            }

            if (!preg_match('/^\d{4}[a-z,A-Z]{2}$/', $postal_code)) {
                $log_error('Invalid postal code');
                $res = rest_ensure_response('Invalid postal code');
                $res->set_status(400);
                return $res;
            }

            $url = $this->boxo_return_base_url . "/service-available/$postal_code";
            $boxo_res = wp_remote_get($url, ['headers' => ['X-Api-Key' => Boxo_Options::api_key()]]);

            if (is_wp_error($boxo_res)) {
                $log_error('wp_remote_get error: ' . wp_json_encode($boxo_res->errors));
                $res = rest_ensure_response('Internal server error');
                $res->set_status(500);
                return $res;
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
                $res = rest_ensure_response('Internal server error');
                $res->set_status(500);
                return $res;
            };

            $body = json_decode(wp_remote_retrieve_body($boxo_res));
            $available = $body->available;
            if (!is_bool($available)) {
                $log_error('Unexpected response: ' . wp_json_encode($boxo_res));
                $res = rest_ensure_response('Internal server error');
                $res->set_status(500);
                return $res;
            }

            if ($available) {
                $log_info('Available');
                return ['available' => true];
            }
            $log_info('Not available');
            return ['available' => false];
        }

        public function has_permission() {
            return true;
        }
    }
}

// BOXO Return base url can be overwritten when using wp-env
$boxo_api = new Boxo_Api(defined('BOXO_RETURN_BASE_URL') ? BOXO_RETURN_BASE_URL : 'https://api.boxo.nu');

// Add API endpoint
add_action('rest_api_init', [$boxo_api, 'add_boxo_available_endpoint']);
