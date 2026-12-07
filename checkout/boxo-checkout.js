if (document.readyState !== 'loading') {
    init()
} else {
    document.addEventListener('DOMContentLoaded', init)
}

async function init() {
    // Must use jQuery for event handlers because propagation of certain events appears to be blocked.
    jQuery(function ($) {
        // AJAX update checkout (incl. total price) on change in relevant data or packaging selection.
        $(document.body).on(
            'change',
            '#billing_country, #billing_postcode, #shipping_country, #shipping_postcode, #ship-to-different-address-checkbox, [name=boxo_packaging]',
            async () => {
                document.body.dispatchEvent(new Event('update_checkout'))
            }
        )
    })

    // Add selected packaging to AJAX request for custom checkouts where the input
    // is not inside the checkout form. When the input is inside the checkout form,
    // the data is already added in post_data, but it's redundantly added here as well.
    jQuery(function ($) {
        $.ajaxPrefilter(function (options) {
            // If anything goes wrong, do not block the AJAX request.
            try {
                if (!options.url?.match(/(wc-ajax=update_order_review|wc-ajax=checkout)/)) {
                    return
                }
                /** @type HTMLInputElement | null */
                const input = document.querySelector('input[name="boxo_packaging"]:checked')
                const packaging = input?.value
                if (!packaging) {
                    // No packaging inputs before postal code check or if
                    // not available.
                    return
                }
                options.data += '&boxo_packaging=' + packaging
            } catch (err) {
                console.error('[BOXO Return]', err)
            }
        })
    })

    const dataEl = document.getElementById('wp-script-module-data-boxo_checkout')
    try {
        const isBlocksCheckout = dataEl?.textContent
            ? JSON.parse(dataEl.textContent).isBlocksCheckout
            : null
        if (isBlocksCheckout) {
            console.warn('[BOXO Return] Blocks Checkout is not supported.')
            return
        }
        console.info('[BOXO Return] Ready')
    } catch (err) {
        console.error(err)
    }
}
