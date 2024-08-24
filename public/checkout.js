import { parsePostalCode } from "../utils/utils.js";

/**
 * @param {string} postalCode
 */
const isBoxoAvailable = async (postalCode) => {
  try {
    // WordPress REST URL depends on configured permalink structure
    const restUrl = document
      .querySelector('link[rel="https://api.w.org/"]')
      ?.getAttribute("href");
    const url = new URL(`${restUrl}boxo/service-available`);
    url.searchParams.set("postal_code", postalCode);

    const res = await fetch(url.toString());
    if (!res.ok) {
      throw new Error(`${res.status} ${res.statusText}`);
    }

    const available = (await res.json()).available;
    if (typeof available !== "boolean") {
      throw new Error("[Boxo Return] Unexpected response");
    }

    return available;
  } catch (err) {
    console.error("[Boxo Return]", err);
    return false;
  }
};

const boxoField = document.getElementById("add_boxo_field");
if (!boxoField) {
  throw new Error("[Boxo Return] Could not get boxo field");
}

const checkBoxoAvailable = async () => {
  boxoField.removeAttribute("data-visible");

  const billingPostalCodeInput = document.getElementById("billing_postcode");
  if (!(billingPostalCodeInput instanceof HTMLInputElement)) {
    throw new Error("[Boxo Return] Could not get billing postal code input");
  }

  const billingCountrySelect = document.getElementById("billing_country");
  if (!(billingCountrySelect instanceof HTMLSelectElement)) {
    throw new Error("[Boxo Return] Could not get billing country select");
  }

  const shippingAddressCheckbox = document.getElementById(
    "ship-to-different-address-checkbox"
  );
  const shippingPostalCodeInput = document.getElementById("shipping_postcode");
  const shippingCountrySelect = document.getElementById("shipping_country");

  // Shipping address is billing address if no separate shipping address is provided
  const hasShippingAddress =
    shippingAddressCheckbox instanceof HTMLInputElement &&
    shippingAddressCheckbox?.checked;

  const country =
    hasShippingAddress && shippingCountrySelect instanceof HTMLSelectElement
      ? shippingCountrySelect.value
      : billingCountrySelect.value;
  if (country !== "NL") {
    return;
  }

  const postalCode = parsePostalCode(
    hasShippingAddress && shippingPostalCodeInput instanceof HTMLInputElement
      ? shippingPostalCodeInput.value
      : billingPostalCodeInput.value
  );
  if (postalCode && (await isBoxoAvailable(postalCode))) {
    boxoField.setAttribute("data-visible", "true");
  }
};

const init = () => {
  checkBoxoAvailable();

  // Must use jQuery for this event handler because propagation of the country select change event seems to be blocked
  jQuery(function ($) {
    $(document.body).on(
      "change",
      "#billing_country, #billing_postcode, #shipping_country, #shipping_postcode, #ship-to-different-address-checkbox",
      checkBoxoAvailable
    );
  });

  document.getElementById("add_boxo_field")?.addEventListener("change", () => {
    document
      ?.querySelector("body")
      ?.dispatchEvent(new Event("update_checkout"));
  });
};

if (document.readyState !== "loading") {
  init();
} else {
  document.addEventListener("DOMContentLoaded", init);
}
