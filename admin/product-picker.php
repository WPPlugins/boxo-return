<?php

if (!defined('ABSPATH')) {
    // Exit if accessed directly.
    exit;
}

if (!class_exists('Boxo_ProductPicker')) {
    class Boxo_ProductPicker
    {
        /**
         * Renders a product picker.
         *
         * The product picker can be used as a form element with the given name.
         * The value of the input is a comma-separated list of product IDs.
         * Missing or duplicate products are removed.
         *
         * @param string $name Name used for the form element.
         * @param string $value Initial value of the picker.
         * @return string HTML for the picker.
         */
        public static function render($name, $value)
        {
            $initial_selected = [];
            $ids = array_unique(explode(',', $value));
            foreach ($ids as $id) {
                $product = wc_get_product($id);
                if (!($product instanceof WC_Product)) {
                    continue;
                }
                $image_data = wp_get_attachment_image_src(
                    intval($product->get_image_id()),
                    [30, 30],
                );
                array_push($initial_selected, [
                    'id' => $id,
                    'title' => $product->get_title(),
                    'image' => is_array($image_data) ? $image_data[0] : null,
                ]);
            }
            usort(
                $initial_selected,
                function ($a, $b) {
                    return strcasecmp($a['title'], $b['title']);
                }
            );

            $name_safe = esc_attr($name);
            $initial_selected_json = json_encode($initial_selected);
            $ajax_url_safe = esc_js(admin_url('admin-ajax.php'));
            $nonce_safe = esc_js(wp_create_nonce('boxo'));
            $search_label_safe = esc_html__('Add a product:', 'boxo-return');
            $search_placeholder_safe = esc_attr__('Product name', 'boxo-return');
            $loading_indicator_url_safe = esc_attr__(admin_url('images/loading.gif'));
            $no_results_safe = esc_html__('No products found.', 'boxo-return');
            $remove_safe = esc_html__('Remove', 'boxo-return');

            return <<<HTML
            <div 
                class="bxpp" 
                x-data="productPicker('$ajax_url_safe', '$nonce_safe')"
            >
                <script class="bxpp_initial-selected-json" type="application/json">
                    $initial_selected_json
                </script>
                <input name="$name_safe" value="$value" hidden :value="value()">
                <div class="bxpp_search">
                    <label class="bxpp_search-input-container">
                    $search_label_safe
                    <input
                        type="search" 
                        aria-autocomplete="list"
                        aria-controls="bxpp_$name_safe-search-results"
                        placeholder="$search_placeholder_safe" 
                        x-model.debounce.300="keyword"
                        @keydown.enter="handleEnterPress"
                        @focus="open = true"
                        @blur="open = false"
                    >
                    <img 
                        src="$loading_indicator_url_safe" 
                        alt="Loading indicator"
                        x-show="loading"
                    > 
                    </label>
                    <ul 
                        id="bxpp_$name_safe-search-results" 
                        class="bxpp_search-results" 
                        x-show="open"
                        role="listbox">
                        <template x-for="product in searchResults()">
                            <!-- Using mousedown instead of click event because of disappearing results element. -->
                            <li 
                                class="bxpp_search-result clickable" 
                                :class="product.selected && 'selected'"
                                role="option"
                                @mousedown.prevent.capture="handleSearchResultClick(product.id, product.title, product.image)"
                            >
                                <img class="bxpp_search-result-image" :src="product.image" loading="lazy">
                                <span x-text="product.title"></span>
                            </li>
                        </template>
                        <template x-if="!hasSearchResults()">
                            <li class="bxpp_search-result">$no_results_safe</li>
                        </template>
                        <div x-intersect.parent.margin.200px="fetchProducts"></div>
                    </ul>
                </div>
                <div class="bxpp_selected-products-viewport">
                    <table class="widefat fixed striped" x-show="hasSelectedProducts()">
                        <tbody>
                            <template x-for="product in selectedProducts()">
                                <tr>
                                    <td class="bxpp_selected-product-image-column">
                                        <img class="bxpp_selected-product-image" :src="product.image" loading="lazy">
                                    </td>
                                    <td x-text="product.title"></td>
                                    <td>
                                        <button 
                                            class="button-secondary" 
                                            type="button" 
                                            @click="handleRemoveProductClick(product.id)"
                                        >
                                        $remove_safe
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            HTML;
        }
    }
}
