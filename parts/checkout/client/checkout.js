/**
 * Checkout: small improvements only. Without this script the checkout works the same.
 *
 * - The order summary folds in on small screens (it is a <details>, open by default).
 * - A form is sent once: the button waits while the next page loads.
 * - After a refused form the focus goes to the list of errors, so it is read out and each error links to its field.
 * - One-page checkout: the billing address folds away while "same as the delivery address" is ticked. The server
 *   copies the delivery address either way.
 */

const NARROW = '(max-width: 52em)';

function foldSummary() {
  const summary = document.querySelector('[data-silvershop-checkout-summary]');
  if (summary && window.matchMedia(NARROW).matches) summary.open = false;
}

function sendOnce(event) {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || !form.closest('[data-silvershop-checkout]')) return;
  if (form.dataset.silvershopCheckoutSent) {
    event.preventDefault();
    return;
  }
  form.dataset.silvershopCheckoutSent = 'true';
  form.querySelectorAll('[data-silvershop-checkout-submit]').forEach((button) => {
    button.setAttribute('aria-disabled', 'true');
  });
}

function sameBilling() {
  const toggle = document.querySelector('[data-silvershop-checkout] input[name="BillingSameAsShipping"]');
  const section = document.querySelector('[data-silvershop-checkout] .silvershop-checkout-section--billing');
  if (!toggle || !section) return;
  const apply = () => {
    section.hidden = toggle.checked;
  };
  toggle.addEventListener('change', apply);
  apply();
}

function focusErrors() {
  const errors = document.querySelector('[data-silvershop-checkout-errors]');
  if (errors) errors.focus();
}

if (document.querySelector('[data-silvershop-checkout]')) {
  foldSummary();
  sameBilling();
  focusErrors();
  document.addEventListener('submit', sendOnce);
  // Back to a page kept by the browser: let the form be sent again.
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelectorAll('[data-silvershop-checkout-sent]').forEach((form) => {
      delete form.dataset.silvershopCheckoutSent;
    });
    document.querySelectorAll('[data-silvershop-checkout-submit][aria-disabled]').forEach((button) => {
      button.removeAttribute('aria-disabled');
    });
  });
}
