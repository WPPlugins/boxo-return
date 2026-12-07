<?php

/*
* Plugin Name: BOXO Return
* Version: 0.0.78
* Requires at least: 6.5
* Requires PHP: 7.1
* Description: Allows customers to select reusable packaging during checkout.
* Author: BOXO
* Author URI: https://www.boxo.nu
* Developer: BOXO
* Developer URI: https://www.boxo.nu
* License: GPLv2
* License URI: https://www.gnu.org/licenses/gpl-2.0.html
* Requires Plugins: woocommerce
* Text Domain: boxo-return
* Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

const BOXO_RETURN_PLUGIN_VERSION = "0.0.78";

include plugin_dir_path(__FILE__) . 'domain/constants.php';
include plugin_dir_path(__FILE__) . 'domain/eligible.php';
include plugin_dir_path(__FILE__) . 'domain/postal-code.php';
include plugin_dir_path(__FILE__) . 'includes/setup.php';
include plugin_dir_path(__FILE__) . 'includes/options.php';
include plugin_dir_path(__FILE__) . 'includes/ajax.php';
include plugin_dir_path(__FILE__) . 'external/boxo-return-api.php';
if (is_admin()) {
    include plugin_dir_path(__FILE__) . 'admin/admin.php';
    include plugin_dir_path(__FILE__) . 'admin/settings.php';
    include plugin_dir_path(__FILE__) . 'admin/order.php';
    include plugin_dir_path(__FILE__) . 'admin/category-picker.php';
    include plugin_dir_path(__FILE__) . 'admin/product-picker.php';
}
include plugin_dir_path(__FILE__) . 'checkout/checkout.php';

register_activation_hook(__FILE__, 'Boxo_Setup::handle_activation');
register_deactivation_hook(__FILE__, 'Boxo_Setup::handle_deactivation');

// BOXO Return plugin is incompatible with Checkout Blocks.
add_action('before_woocommerce_init', function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, false);
    }
});

add_action('init', 'boxo_load_textdomain');

/**
 * @return void
 */
function boxo_load_textdomain()
{
    load_plugin_textdomain('boxo-return', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
