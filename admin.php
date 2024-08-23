<?php
if (!defined('ABSPATH')) {
    // Exit if accessed directly
    exit;
}

if (!class_exists('Boxo_Admin')) {
    class Boxo_Admin {
        public static function add_section_header() {
            // Empty
        }
        public static function add_api_key_field() {
            $value = Boxo_Options::api_key();
?>
            <input id="boxo_api-key-input" class="regular-text" name="boxo_options[api_key]" type="password" value="<?php echo esc_attr($value) ?>">
        <?php
        }
        public static function add_deposit_cents_field() {
            $value = Boxo_Options::deposit_cents();
        ?>
            <input id="boxo_deposit-cents-input" name="boxo_options[deposit_cents]" type="number" min="0" max="10000" value="<?php echo esc_attr($value) ?>">
        <?php
        }
        public static function settings_init() {
            if (!current_user_can('manage_options')) {
                return;
            }

            register_setting('boxo', 'boxo_options');

            add_settings_section(
                'section',
                'Settings',
                'Boxo_Admin::add_section_header',
                'boxo'
            );

            add_settings_field(
                'api_key',
                'API Key',
                'Boxo_Admin::add_api_key_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_api-key-input',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'deposit_cents',
                'Deposit amount in cents',
                'Boxo_Admin::add_deposit_cents_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_deposit-cents-input',
                    'class' => 'boxo_row',
                ]
            );
        }
        public static function add_options_page() {
            if (!current_user_can('manage_options')) {
                return;
            }

            if (isset($_GET['settings-updated'])) {
                add_settings_error('boxo_messages', 'settings_updated', 'Settings saved', 'updated');
            }
            settings_errors('boxo_messages');
        ?>
            <div class="wrap">
                <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
                <form action="options.php" method="post">
                    <?php
                    settings_fields('boxo');
                    do_settings_sections('boxo');
                    submit_button('Save');
                    ?>
                </form>
            </div>
<?php
        }
        public static function add_menu_item() {
            if (!current_user_can('manage_options')) {
                return;
            }

            add_menu_page(
                'Boxo Return',
                'Boxo Return',
                'manage_options',
                'boxo-return',
                'Boxo_Admin::add_options_page'
            );
        }
        public static function plugin_action_links($links) {
            // TODO: update url:
            $url = admin_url('admin.php?page=boxo-return');
            $action_links = array(
                'settings' => '<a href="' . $url . '">Settings</a>',
            );
            return array_merge($action_links, $links);
        }
    }
}


add_action('admin_menu', 'Boxo_Admin::add_menu_item');
add_action('admin_init', 'Boxo_Admin::settings_init');
add_filter('plugin_action_links_boxo-return/boxo-return.php', 'Boxo_Admin::plugin_action_links');
