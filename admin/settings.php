<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

// Add settings page.
add_action('admin_init', 'Boxo_Settings::init');

// Add javascript.
add_action('admin_enqueue_scripts', 'Boxo_Settings::enqueue_scripts');

// When saving, make sure checkbox input is saved as boolean.
add_filter('pre_update_option_boxo_options', function ($vals) {
    // If filter arg type is incorrect due to external code, just get out of the way and return the arg.
    if (!is_array($vals)) {
        return $vals;
    }
    $vals['disposable_fee_enabled'] = isset($vals['disposable_fee_enabled']) ? true : false;
    $vals['cart_limit_enabled'] = isset($vals['cart_limit_enabled']) ? true : false;
    return $vals;
}, 10, 1);

if (!class_exists('Boxo_Settings')) {
    class Boxo_Settings
    {
        /**
         * @return void
         */
        public static function init()
        {
            if (!current_user_can('manage_woocommerce')) {
                return;
            }

            register_setting('boxo', 'boxo_options');

            // Allow Shop Manager role to update settings.
            add_filter('option_page_capability_boxo', function () {
                return 'manage_woocommerce';
            });

            add_settings_section(
                'section',
                __('Settings', 'boxo-return'),
                'Boxo_Settings::add_section_header',
                'boxo'
            );

            add_settings_field(
                'api_key',
                __('API Key', 'boxo-return'),
                'Boxo_Settings::add_api_key_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_api-key-input',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'deposit_cents',
                __('Deposit amount in cents', 'boxo-return'),
                'Boxo_Settings::add_deposit_cents_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_deposit-cents-input',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'disposable_fee_enabled',
                __('Single-use packaging fee', 'boxo-return'),
                'Boxo_Settings::add_disposable_fee_enabled_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_disposable-fee-enabled-input',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'selection_mode',
                __('Packaging selection', 'boxo-return'),
                'Boxo_Settings::add_selection_mode_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_selection-mode-select',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'info_url',
                __('URL to information page (optional)', 'boxo-return'),
                'Boxo_Settings::add_info_url_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_info-url-input',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'category_allow_mode',
                __('Category filter', 'boxo-return'),
                'Boxo_Settings::add_category_allow_mode_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_category-allow-mode-select',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'product_allow_mode',
                __('Product filter', 'boxo-return'),
                'Boxo_Settings::add_product_allow_mode_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_product-allow-mode-select',
                    'class' => 'boxo_row',
                ]
            );

            add_settings_field(
                'cart_limit_enabled',
                __('Cart limit', 'boxo-return'),
                'Boxo_Settings::add_cart_limit_enabled_field',
                'boxo',
                'section',
                [
                    'label_for' => 'boxo_cart-limit-enabled-input',
                    'class' => 'boxo_row',
                ]
            );

            wp_enqueue_style('boxo_product_picker', plugins_url('product-picker.css', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
            wp_enqueue_style('boxo_settings', plugins_url('settings.css', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
        }

        /**
         * @return void
         */
        public static function add_section_header()
        {
            // Empty but required.
        }

        /**
         * @param mixed $hook_suffix
         * @return void
         */
        public static function enqueue_scripts($hook_suffix)
        {
            // Only load on admin page for boxo-return.
            if (!is_string($hook_suffix) || strpos($hook_suffix, 'boxo-return') === false) {
                return;
            }
            wp_enqueue_script('alpine-intersect', 'https://cdn.jsdelivr.net/npm/@alpinejs/intersect@3.14.5/dist/cdn.min.js', [], '3.14.5', true);
            wp_enqueue_script('alpine', 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.5/dist/cdn.min.js', [], '3.14.5', true);
            wp_enqueue_script('boxo_product_picker', plugins_url('product-picker.js', __FILE__), [], BOXO_RETURN_PLUGIN_VERSION);
        }

        /**
         * @return void
         */
        public static function add_api_key_field()
        {
            $value_safe = esc_attr(Boxo_Options::api_key());
            $description_safe = esc_html__('Enter the API key provided by BOXO Return.', 'boxo-return');
            // The actual API key needs to be present in this input, so that it will not be cleared from storage on save.
            echo <<<HTML
            <input 
                id="boxo_api-key-input" 
                class="regular-text" 
                name="boxo_options[api_key]" 
                type="password" 
                value="$value_safe"
                aria-describedby="boxo_api-key-description"
            >
            <p class="description" id="boxo_api-key-description">$description_safe</p>
            HTML;
        }

        /**
         * @return void
         */
        public static function add_deposit_cents_field()
        {
            $value_safe = esc_attr(strval(Boxo_Options::deposit_cents()));
            echo <<<HTML
            <input id="boxo_deposit-cents-input" name="boxo_options[deposit_cents]" type="number" min="0" max="10000" value="$value_safe">
            HTML;
        }

        /**
         * @return void
         */
        public static function add_disposable_fee_enabled_field()
        {
            $enabled = Boxo_Options::disposable_fee_enabled();
            $enabled_safe = $enabled ? 'true' : 'false';
            $checked_attb_safe = $enabled ? 'checked' : '';
            $label_safe = esc_html__('Enable single-use packaging fee', 'boxo-return');
            $description_safe = esc_html__('If enabled, a fee is charged when the customer does not select reusable packaging.', 'boxo-return');
            $fee_safe = esc_attr(strval(Boxo_Options::disposable_fee_cents()));
            $cents_label_safe = esc_html__('Fee in cents:', 'boxo-return');
            echo <<<HTML
            <div class="boxo_settings-field" x-data="{enabled: $enabled_safe}">
                <div>
                    <label>
                        <input 
                            id="boxo_disposable-fee-enabled-input" 
                            name="boxo_options[disposable_fee_enabled]" 
                            type="checkbox" 
                            $checked_attb_safe
                            x-model="enabled"
                            aria-describedby="boxo_disposable-fee-enabled-description"
                        >
                        $label_safe
                    </label>
                    <p class="description" id="boxo_disposable-fee-enabled-description">$description_safe</p>
                </div>
                <!-- Using x-show instead of x-if, so that invisible settings are not cleared on save. -->
                <label x-show="enabled" x-cloak>
                $cents_label_safe
                    <input 
                        name="boxo_options[disposable_fee_cents]" 
                        type="number" 
                        min="0" 
                        max="10000" 
                        value="$fee_safe"
                    >
                </label>
            </div>
            HTML;
        }

        /**
         * @return void
         */
        public static function add_selection_mode_field()
        {
            $selection_mode = Boxo_Options::selection_mode();
            $default_packaging = Boxo_Options::default_packaging();

            $choice_safe = Boxo_Options::SELECTION_MODE_CHOICE;
            $force_reusable_safe = Boxo_Options::SELECTION_MODE_FORCE_REUSABLE;
            $reusable_safe = Boxo_Options::DEFAULT_PACKAGING_REUSABLE;
            $disposable_safe = Boxo_Options::DEFAULT_PACKAGING_DISPOSABLE;

            $choice_selected_attb_safe = $selection_mode === Boxo_Options::SELECTION_MODE_CHOICE ? 'selected' : '';
            $force_reusable_selected_attb_safe = $selection_mode === Boxo_Options::SELECTION_MODE_FORCE_REUSABLE ? 'selected' : '';
            $reusable_selected_attb_safe = $default_packaging === Boxo_Options::DEFAULT_PACKAGING_REUSABLE ? 'selected' : '';
            $disposable_selected_attb_safe = $default_packaging === Boxo_Options::DEFAULT_PACKAGING_DISPOSABLE ? 'selected' : '';

            $default_packaging_label_safe = esc_html__('Default selection:', 'boxo-return');
            $choice_label_safe = esc_html__('Customer chooses packaging', 'boxo-return');
            $force_reusable_label_safe = esc_html__('Always use reusable packaging when possible', 'boxo-return');
            $reusable_label_safe = esc_html__('Reusable packaging', 'boxo-return');
            $disposable_label_safe = esc_html__('Single-use packaging', 'boxo-return');

            echo <<<HTML
                <div class="boxo_settings-field" x-data="{selectionMode: '$selection_mode'}">
                    <select 
                        id="boxo_selection-mode-select" 
                        name="boxo_options[selection_mode]" 
                        class="regular-text"
                        x-model="selectionMode"
                        >
                        <option value="$choice_safe" $choice_selected_attb_safe>$choice_label_safe</option>
                        <option value="$force_reusable_safe" $force_reusable_selected_attb_safe>$force_reusable_label_safe</option>
                    </select>
                    <!-- Using x-show instead of x-if, so that invisible settings are not cleared on save. -->
                    <label x-show="selectionMode === 'choice'" x-cloak>
                    $default_packaging_label_safe
                        <select name="boxo_options[default_packaging]" class="regular-text">
                            <option value="$reusable_safe" $reusable_selected_attb_safe>$reusable_label_safe</option>
                            <option value="$disposable_safe" $disposable_selected_attb_safe>$disposable_label_safe</option>
                        </select>
                    </label>
                </div>
            HTML;
        }

        /**
         * @return void
         */
        public static function add_info_url_field()
        {
            $value_safe = esc_attr(Boxo_Options::info_url());
            $description_safe = esc_html__('Will open in a new tab when the customer clicks the information button. Defaults to BOXO Return homepage.', 'boxo-return');
            echo <<<HTML
            <input 
                id="boxo_info-url-input" 
                class="regular-text" 
                name="boxo_options[info_url]" 
                type="url" 
                value="$value_safe"
                aria-describedby="boxo_info-url-description"
            >
            <p class="description" id="boxo_info-url-description">$description_safe</p>
            HTML;
        }

        /**
         * @return void
         */
        public static function add_category_allow_mode_field()
        {
            $allow_mode = Boxo_Options::category_allow_mode();

            $all_safe = Boxo_Constants::CATEGORY_ALLOW_MODE_ALL;
            $all_except_excluded_safe = Boxo_Constants::CATEGORY_ALLOW_MODE_ALL_EXCEPT_EXCLUDED;
            $included_only_safe = Boxo_Constants::CATEGORY_ALLOW_MODE_INCLUDED_ONLY;

            $all_selected_attb_safe = $allow_mode === Boxo_Constants::CATEGORY_ALLOW_MODE_ALL ? 'selected' : '';
            $all_except_excluded_selected_attb_safe = $allow_mode === Boxo_Constants::CATEGORY_ALLOW_MODE_ALL_EXCEPT_EXCLUDED ? 'selected' : '';
            $included_only_selected_attb_safe = $allow_mode === Boxo_Constants::CATEGORY_ALLOW_MODE_INCLUDED_ONLY ? 'selected' : '';

            $all_label_safe = esc_html__('No category filter', 'boxo-return');
            $all_except_excluded_label_safe = esc_html__('Exclude products in these categories:', 'boxo-return');
            $included_only_label_safe = esc_html__('Only include products in these categories:', 'boxo-return');

            $allow_mode_safe = esc_js($allow_mode);

            $excluded_category_picker = Boxo_CategoryPicker::render(
                'boxo_options[excluded_category_ids]',
                Boxo_Options::excluded_category_ids()
            );

            $included_category_picker = Boxo_CategoryPicker::render(
                'boxo_options[included_category_ids]',
                Boxo_Options::included_category_ids()
            );

            echo <<<HTML
            <div class="boxo_settings-field" x-data="{allowMode: '$allow_mode_safe'}">
                <select 
                    id="boxo_category-allow-mode-select" 
                    name="boxo_options[category_allow_mode]" 
                    class="regular-text"
                    x-model="allowMode">
                    <option value="$all_safe" $all_selected_attb_safe>$all_label_safe</option>
                    <option value="$all_except_excluded_safe" $all_except_excluded_selected_attb_safe>$all_except_excluded_label_safe</option>
                    <option value="$included_only_safe" $included_only_selected_attb_safe>$included_only_label_safe</option>
                </select>
                <!-- Using x-show instead of x-if, so that invisible settings are not cleared on save. -->
                <div x-show="allowMode === '$all_except_excluded_safe'" x-cloak>
                    $excluded_category_picker
                </div>
                <div x-show="allowMode === '$included_only_safe'" x-cloak>
                    $included_category_picker
                </div>
            </div>
            HTML;
        }

        /**
         * @return void
         */
        public static function add_product_allow_mode_field()
        {
            $allow_mode = Boxo_Options::product_allow_mode();

            $all_safe = Boxo_Constants::PRODUCT_ALLOW_MODE_ALL;
            $all_except_excluded_safe = Boxo_Constants::PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED;
            $included_only_safe = Boxo_Constants::PRODUCT_ALLOW_MODE_INCLUDED_ONLY;

            $all_selected_attb_safe = $allow_mode === Boxo_Constants::PRODUCT_ALLOW_MODE_ALL ? 'selected' : '';
            $all_except_excluded_selected_attb_safe = $allow_mode === Boxo_Constants::PRODUCT_ALLOW_MODE_ALL_EXCEPT_EXCLUDED ? 'selected' : '';
            $included_only_selected_attb_safe = $allow_mode === Boxo_Constants::PRODUCT_ALLOW_MODE_INCLUDED_ONLY ? 'selected' : '';

            $all_label_safe = esc_html__('No product filter', 'boxo-return');
            $all_except_excluded_label_safe = esc_html__('Exclude these products:', 'boxo-return');
            $included_only_label_safe = esc_html__('Include these products:', 'boxo-return');

            $description_safe = esc_html__('Product filter settings override category filter settings when both apply to the same product.', 'boxo-return');

            $allow_mode_safe = esc_js($allow_mode);

            $excluded_product_picker = Boxo_ProductPicker::render(
                'boxo_options[excluded_product_ids]',
                Boxo_Options::excluded_product_ids()
            );

            $included_product_picker = Boxo_ProductPicker::render(
                'boxo_options[included_product_ids]',
                Boxo_Options::included_product_ids()
            );

            echo <<<HTML
            <div class="boxo_settings-field" x-data="{allowMode: '$allow_mode_safe'}">
                <div>
                    <select 
                        id="boxo_product-allow-mode-select" 
                        name="boxo_options[product_allow_mode]" 
                        class="regular-text"
                        x-model="allowMode">
                        <option value="$all_safe" $all_selected_attb_safe>$all_label_safe</option>
                        <option value="$all_except_excluded_safe" $all_except_excluded_selected_attb_safe>$all_except_excluded_label_safe</option>
                        <option value="$included_only_safe" $included_only_selected_attb_safe>$included_only_label_safe</option>
                    </select>
                    <p class="description">$description_safe</p>
                </div>
                <!-- Using x-show instead of x-if, so that invisible settings are not cleared on save. -->
                <div x-show="allowMode === '$all_except_excluded_safe'" x-cloak>
                    $excluded_product_picker
                </div>
                <div x-show="allowMode === '$included_only_safe'" x-cloak>
                    $included_product_picker
                </div>
            </div>
            HTML;
        }

        /**
         * @return void
         */
        public static function add_cart_limit_enabled_field()
        {
            $enabled = Boxo_Options::cart_limit_enabled();
            $enabled_safe = $enabled ? 'true' : 'false';
            $checked_attb_safe = $enabled ? 'checked' : '';
            $label_safe = esc_html__('Enable cart limit', 'boxo-return');
            $description_safe = esc_html__('If enabled, reusable packaging will not be available when the cart exceeds the set amount of items.', 'boxo-return');
            $limit_safe = esc_attr(strval(Boxo_Options::cart_limit()));
            $limit_label_safe = esc_html__('Max items:', 'boxo-return');
            echo <<<HTML
            <div class="boxo_settings-field" x-data="{enabled: $enabled_safe}">
                <div>
                    <label>
                        <input 
                            id="boxo_cart-limit-enabled-input" 
                            name="boxo_options[cart_limit_enabled]" 
                            type="checkbox" 
                            $checked_attb_safe
                            x-model="enabled"
                            aria-describedby="boxo_cart-limit-enabled-description"
                        >
                        $label_safe
                    </label>
                    <p class="description" id="boxo_cart-limit-enabled-description">$description_safe</p>
                </div>
                <!-- Using x-show instead of x-if, so that invisible settings are not cleared on save. -->
                <label x-show="enabled" x-cloak>
                $limit_label_safe
                    <input 
                        name="boxo_options[cart_limit]" 
                        type="number" 
                        min="0" 
                        max="10000" 
                        value="$limit_safe"
                    >
                </label>
            </div>
            HTML;
        }
    }
}
