<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_CategoryPicker')) {
    class Boxo_CategoryPicker
    {
        /**
         * Renders a category picker.
         *
         * The category picker can be used as a form element with the given name.
         * The value of the input is a comma-separated list of category IDs.
         *
         * @param string $name Name used for the form element.
         * @param string $value Initial value of the picker.
         * @return string HTML for the picker.
         */
        public static function render($name, $value)
        {
            $initial_categories = [];
            $ids = array_map(
                function ($str) {
                    return intval($str);
                },
                explode(',', $value)
            );

            $name_safe = esc_attr($name);

            $picker = wp_terms_checklist(0, [
                'taxonomy' => 'product_cat',
                'selected_cats' => $ids,
                'checked_ontop' => true,
                'echo' => false,
            ]);

            return <<<HTML
            <input name="$name_safe" type="hidden" value="$value">
            <div 
                style="list-style: none;" 
                onchange="
                    const newValue = Array.from(this.querySelectorAll('input'))
                        .filter((input) => input.checked)
                        .map((input) => input.value)
                        .join(',')
                    const input = document.querySelector(`input[name=\${CSS.escape('$name')}]`)
                    input.value = newValue
                "
            >
                $picker
            </div>
            HTML;
        }
    }
}
