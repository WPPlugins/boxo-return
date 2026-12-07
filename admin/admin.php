<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

// Add boxo menu item.
add_action('admin_menu', 'Boxo_Admin::add_menu_item');

// Add settings link to plugin page.
add_filter('plugin_action_links_boxo-return/boxo-return.php', 'Boxo_Admin::add_settings_link');

if (!class_exists('Boxo_Admin')) {
    class Boxo_Admin
    {
        /**
         * @return void
         */
        public static function add_menu_item()
        {
            if (!current_user_can('manage_woocommerce')) {
                return;
            }

            add_menu_page(
                'BOXO Return',
                'BOXO Return',
                'manage_woocommerce',
                'boxo-return',
                'Boxo_Admin::add_options_page',
                'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTI4IiBoZWlnaHQ9IjEyOCIgdmlld0JveD0iMCAwIDEyOCAxMjgiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxwYXRoIGQ9Ik0xMDAuMjggNjcuMDQzNEM5OC40NTAxIDY0LjcxMDEgOTYuMjIyOCA2Mi43NTMzIDkzLjYyMjUgNjEuMTkxNEM5NS4wNTk1IDU5Ljg3NjQgOTYuMzM0MyA1OC4zNDk2IDk3LjQzNTggNTYuNjIxOEM5OS43NDM3IDUzLjAwMTMgMTAwLjkxNCA0OC44MDkzIDEwMC45MTQgNDQuMTU5OUMxMDAuOTE0IDM2LjU4NTIgOTcuOTk1MiAzMC4zNjk4IDkyLjIzOTQgMjUuNjg1MkM4Ni42NjM1IDIxLjE1MzMgNzguMjY3MSAxOC44NTU1IDY3LjI4MjYgMTguODU1NUgyOC4xNjAyVjEwOS4xNTlINzEuMTgzMUM4Mi4xNTAyIDEwOS4xNTkgOTAuNTk0OCAxMDYuNTM1IDk2LjI4MjIgMTAxLjM2MkMxMDIuMDQxIDk2LjEyODEgMTA0Ljk2IDg5LjM4NiAxMDQuOTYgODEuMzIxQzEwNC45NiA3NS44MDYzIDEwMy4zODYgNzEuMDAyNiAxMDAuMjggNjcuMDQzNFpNNTMuOTE2NyAzOS43MjQ3SDY1LjExNTdDNjguNTIxIDM5LjcyNDcgNzEuMTA3NyA0MC40NSA3Mi44MDUxIDQxLjg4MTRDNzQuNTU4NyA0My4zNjI1IDc1LjQ0NyA0NS40MDc5IDc1LjQ0NyA0Ny45NjA4Qzc1LjQ0NyA1MC42ODIyIDc0LjU3MDkgNTIuODU4NSA3Mi44NDQgNTQuNDI5NkM3MS4xNDU1IDU1Ljk3NDYgNjguNTQ1MyA1Ni43NTg4IDY1LjExNTcgNTYuNzU4OEg1My45MTY3VjM5LjcyNDdaTTc2LjM0NDQgODUuNzg2Qzc0LjY0MTcgODcuNDQ3NSA3Mi4wMjkzIDg4LjI4OTIgNjguNTgyOCA4OC4yODkySDUzLjkxNjdWNzAuODMyOEg2OC41ODI4QzcyLjAwMjkgNzAuODMyOCA3NC41OTc2IDcxLjU4ODIgNzYuMjkzNyA3My4wNzcxQzc4LjAzMjQgNzQuNjAyNiA3OC45MTU1IDc2LjY2NTIgNzguOTE1NSA3OS4yMDlDNzguOTE1MSA4MS45MTE3IDc4LjA0OTcgODQuMTI0OSA3Ni4zNDQ0IDg1Ljc4NloiIGZpbGw9ImJsYWNrIi8+Cjwvc3ZnPgo='
            );
        }

        /**
         * @return void
         */
        public static function add_options_page()
        {
            if (!current_user_can('manage_woocommerce')) {
                return;
            }

            if (isset($_GET['settings-updated'])) {
                add_settings_error('boxo_messages', 'settings_updated', esc_html__('Settings saved', 'boxo-return'), 'updated');
            }
            settings_errors('boxo_messages');

            $title_safe = esc_html(get_admin_page_title());
            echo <<<HTML
            <div class="wrap">
                <h1>$title_safe</h1>
                <form action="options.php" method="post">
            HTML;
            settings_fields('boxo');
            do_settings_sections('boxo');
            submit_button(esc_html__('Save', 'boxo-return'));
            echo <<<HTML
                </form>
            </div>
            HTML;
        }

        /**
         * @param mixed $links
         * @return mixed
         */
        public static function add_settings_link($links)
        {
            // If filter arg type is incorrect due to external code, just get out of the way and return the arg.
            if (!is_array($links)) {
                return $links;
            }
            $url = admin_url('admin.php?page=boxo-return');
            $action_links = array(
                'settings' => '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'boxo-return') . '</a>',
            );
            return array_merge($action_links, $links);
        }
    }
}
