/**
 * @typedef {{id: number; title: string, image: string | null}} Product
 */

document.addEventListener('alpine:init', () => {
    /**
     * @param {string} ajaxUrl
     * @param {string} nonce
     */
    const productPicker = (ajaxUrl, nonce) => ({
        // State
        /** @type {Map<number, Product>} */
        _selected: new Map(),
        /** @type {{products: Product[], cursor: string | null}} */
        _fetched: {
            products: [],
            cursor: null,
        },
        open: false,
        keyword: '',
        loading: false,
        hasMore: true,

        // Derived state
        value() {
            return Array.from(this._selected.keys()).join(',')
        },
        hasSelectedProducts() {
            return this._selected.size > 0
        },
        hasSearchResults() {
            return this._fetched.products.length > 0
        },
        selectedProducts() {
            return Array.from(this._selected.values()).sort((a, b) =>
                a.title.localeCompare(b.title)
            )
        },
        searchResults() {
            return this._fetched.products.map((p) => ({
                ...p,
                selected: this._selected.has(p.id),
            }))
        },

        // Methods
        async init() {
            // @ts-ignore: no Alpine type for 'this'.
            const selectedJSON = this.$root.querySelector('.bxpp_initial-selected-json').innerText
            const parsed = JSON.parse(selectedJSON)
            if (!Array.isArray(parsed)) {
                throw new Error('[BOXO Return] Invalid selected products JSON')
            }
            this._selected = new Map(parsed.map((p) => [parseInt(p.id), p]))
            await this.fetchProducts()
            // @ts-ignore: no Alpine type for 'this'.
            this.$watch('keyword', () => {
                this.clearSearchResults()
                this.fetchProducts()
            })
        },

        async fetchProducts() {
            try {
                if (!this.hasMore) {
                    return
                }
                this.loading = true
                const params = new URLSearchParams({
                    action: 'boxo_product_search',
                    _ajax_nonce: nonce,
                    keyword: this.keyword,
                    ...(this._fetched.cursor ? {cursor: this._fetched.cursor} : {}),
                })
                const res = await fetch(`${ajaxUrl}?${params.toString()}`)
                if (!res.ok) {
                    throw new Error(`[BOXO Return] Fetch products: ${res.status} ${res.statusText}`)
                }
                const body = await res.json()
                if (!Array.isArray(body.data)) {
                    throw new Error('[BOXO Return] Fetch products: invalid response')
                }
                this._fetched.products.push(...body.data)
                switch (typeof body.cursor === 'string') {
                    case true:
                        this._fetched.cursor = body.cursor
                        break
                    case false:
                        this.hasMore = false
                        break
                }
            } catch (err) {
                console.error(err)
            } finally {
                this.loading = false
            }
        },

        clearSearchResults() {
            this._fetched = {
                products: [],
                cursor: null,
            }
            this.hasMore = true
        },

        /**
         * @param {KeyboardEvent} e
         */
        handleEnterPress(e) {
            // Prevent parent form submit.
            e.preventDefault()
        },

        /**
         * @param {number} id
         * @param {string} title
         * @param {string} image
         */
        handleSearchResultClick(id, title, image) {
            if (this._selected.has(id)) {
                this._selected.delete(id)
                return
            }
            this._selected.set(id, {id, title, image})
        },

        /**
         * @param {number} id
         */
        handleRemoveProductClick(id) {
            this._selected.delete(id)
        },
    })

    // @ts-ignore: no Alpine types.
    window.Alpine.data('productPicker', productPicker)
})
