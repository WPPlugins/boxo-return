import {parsePostalCode} from '../utils/utils.js'

const serverData = document.getElementById('boxo-data')
if (!(serverData instanceof HTMLDivElement)) {
  throw new Error('[Boxo Return] Could not get server data')
}

const serviceAvailableUrl = serverData.getAttribute('data-service-available-url')
if (!serviceAvailableUrl) {
  throw new Error('[Boxo Return] Could not get service available URL')
}

const fieldTemplate = document.getElementById('boxo_packaging_field_template')
if (!(fieldTemplate instanceof HTMLTemplateElement)) {
  throw new Error('[Boxo Return] Could not get field template')
}

const addBoxoField = () => {
  const clone = fieldTemplate.content.cloneNode(true)
  fieldTemplate.after(clone)
}

const removeBoxoField = () => {
  document.getElementById('boxo_packaging_field')?.remove()
}

/**
 * Use the Boxo Return API to check whether Boxo is available for a postal code.
 * @param {string} postalCode
 */
const isBoxoAvailable = async (postalCode) => {
  try {
    const url = new URL(serviceAvailableUrl)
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
  removeBoxoField()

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
    addBoxoField()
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
