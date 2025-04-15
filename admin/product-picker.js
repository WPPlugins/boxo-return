document.addEventListener('alpine:init', () => {
  /**
   * @param {string} ajaxUrl
   * @param {string} nonce
   */
  const productPicker = (ajaxUrl, nonce) => ({
    init() {
      this.selectedProducts = JSON.parse(
        // @ts-ignore: no Alpine type for 'this'.
        this.$root.querySelector('.bxpp_initial-products-json').innerText
      )
      this.searchProducts()
      // @ts-ignore: no Alpine type for 'this'.
      this.$watch('keyword', (val) => this.searchProducts(val))
    },

    // State:
    /** @type {{id: string; title: string, image: string | null}[]} */
    selectedProducts: [],
    keyword: '',
    loading: false,
    searchResults: [],

    // Derived state:
    value() {
      return this.selectedProducts.map((p) => p.id).join(',')
    },
    hasSelectedProducts() {
      return this.selectedProducts.length > 0
    },
    hasSearchResults() {
      return this.searchResults.length > 0
    },

    // Methods:
    async searchProducts() {
      this.loading = true

      try {
        const params = new URLSearchParams({
          action: 'boxo_product_search',
          _ajax_nonce: nonce,
          keyword: this.keyword,
          skip: this.selectedProducts.map((p) => p.id).join(',')
        })

        const res = await fetch(ajaxUrl + '?' + params.toString())
        if (!res.ok) {
          console.error('[BOXO Return] Search products: ' + res.status + ' ' + res.statusText)
          this.searchResults = []
          return
        }
        this.searchResults = await res.json()
      } catch (err) {
        console.error(err)
      } finally {
        this.loading = false
      }
    },

    /**
     *
     * @param {KeyboardEvent} e
     */
    handleEnterPress(e) {
      // Prevent parent form submit.
      e.preventDefault()
    },

    /**
     * @param {string} id
     * @param {string} title
     * @param {string} image
     */
    handleSearchResultClick(id, title, image) {
      this.selectedProducts.unshift({id, title, image})
      if (this.keyword) {
        // Clear keyword, which triggers a new blank search automatically.
        this.keyword = ''
        return
      }
      // If keyword was already blank, trigger a new blank search manually.
      this.searchProducts()
    },

    /**
     * @param {string} id
     */
    handleRemoveProductClick(id) {
      this.selectedProducts.splice(
        this.selectedProducts.findIndex((p) => p.id === id),
        1
      )
      this.searchProducts()
    }
  })

  // @ts-ignore: no Alpine types.
  window.Alpine.data('productPicker', productPicker)
})
