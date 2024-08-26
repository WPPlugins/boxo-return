import {parsePostalCode} from '../utils/utils.js'

const boxoField = document.getElementById('boxo_packaging_field')
if (!boxoField) {
  throw new Error('[Boxo Return] Could not get packaging field')
}

/**
 * Use the Boxo Return API to check whether Boxo is available for a postal code.
 * @param {string} postalCode
 */
const isBoxoAvailable = async (postalCode) => {
  try {
    // WordPress REST URL depends on configured permalink structure
    const restUrl = document.querySelector('link[rel="https://api.w.org/"]')?.getAttribute('href')
    const url = new URL(`${restUrl}boxo/service-available`)
    url.searchParams.set('postal_code', postalCode)

    const res = await fetch(url.toString())
    if (!res.ok) {
      console.error(`[Boxo Return] ${res.status} ${res.statusText}`)
      return false
    }

    const available = (await res.json()).available
    if (typeof available !== 'boolean') {
      console.error('[Boxo Return] Unexpected response')
      return false
    }

    return available
  } catch (err) {
    console.error('[Boxo Return]', err)
    return false
  }
}

/**
 * Check whether Boxo can be used and show or hide the packaging input accordingly.
 */
const handleChange = async () => {
  boxoField.removeAttribute('data-visible')

  const billingPostalCodeInput = document.getElementById('billing_postcode')
  if (!(billingPostalCodeInput instanceof HTMLInputElement)) {
    console.error('[Boxo Return] Could not get billing postal code input')
    return
  }

  // Billing country input is either a <select> (multiple countries) or a hidden <input> (single country)
  const billingCountryInput = document.getElementById('billing_country')
  if (
    !(
      billingCountryInput instanceof HTMLSelectElement ||
      billingCountryInput instanceof HTMLInputElement
    )
  ) {
    console.error('[Boxo Return] Could not get billing country input')
    return
  }

  const shippingAddressCheckbox = document.getElementById('ship-to-different-address-checkbox')
  const shippingPostalCodeInput = document.getElementById('shipping_postcode')
  const shippingCountryInput = document.getElementById('shipping_country')

  // Shipping address is billing address if no separate shipping address is provided
  const hasShippingAddress =
    shippingAddressCheckbox instanceof HTMLInputElement && shippingAddressCheckbox?.checked

  console.log('billingCountrySelect.value', billingCountryInput.value)
  const country =
    hasShippingAddress &&
    // Shipping country input is either a <select> (multiple countries) or a hidden <input> (single country)
    (shippingCountryInput instanceof HTMLSelectElement ||
      shippingCountryInput instanceof HTMLInputElement)
      ? shippingCountryInput.value
      : billingCountryInput.value
  if (country !== 'NL') {
    return
  }

  const postalCode = parsePostalCode(
    hasShippingAddress && shippingPostalCodeInput instanceof HTMLInputElement
      ? shippingPostalCodeInput.value
      : billingPostalCodeInput.value
  )
  if (!postalCode) {
    return
  }
  if (await isBoxoAvailable(postalCode)) {
    boxoField.setAttribute('data-visible', 'true')
  }
}

const init = () => {
  handleChange()

  // Must use jQuery for this event handler because propagation of the country select change event seems to be blocked
  jQuery(function ($) {
    $(document.body).on(
      'change',
      '#billing_country, #billing_postcode, #shipping_country, #shipping_postcode, #ship-to-different-address-checkbox',
      handleChange
    )
  })
}

if (document.readyState !== 'loading') {
  init()
} else {
  document.addEventListener('DOMContentLoaded', init)
}
