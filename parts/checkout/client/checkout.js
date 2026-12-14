/**
 * Checkout: small improvements only. Without this script the checkout works the same.
 *
 * - The order summary folds in on small screens (it is a <details>, open by default).
 * - A form is sent once: the button waits while the next page loads.
 * - After a refused form the focus goes to the list of errors, so it is read out; each error in it goes to its field.
 * - One-page checkout: the billing address folds away while "same as the delivery address" is ticked. The server
 *   copies the delivery address either way.
 * - One-page checkout with shipping methods: when the delivery address or the method changes, the server saves them and
 *   sends the methods for that address and the order summary with the new total. Without script the server checks the
 *   method against the address when the order is placed, and shows the new total before taking it.
 * - Delivery step of the stepped checkout: the same for the chosen method (the address is known), so the summary shows
 *   its cost before "Continue". Without script it does after "Continue".
 * - One-page checkout: the password for an account only shows (and is asked for) once "create an account" is ticked.
 *   Without script it stays visible, and the server ignores it unless the box is ticked.
 * - Paying a placed order again: the card fields only while a method that takes them is chosen, and required then.
 *   Without script they are all shown, and the server only asks for them for such a method.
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

let announcer = null;

function announce(text) {
  if (!text) return;
  if (!announcer) {
    announcer = document.createElement('div');
    announcer.className = 'silvershop-ui-hidden-text';
    announcer.setAttribute('role', 'status');
    document.body.append(announcer);
  }
  announcer.textContent = '';
  window.setTimeout(() => { announcer.textContent = text; }, 100);
}

function element(html) {
  const template = document.createElement('template');
  template.innerHTML = (html || '').trim();
  return template.content.firstElementChild;
}

function showDelivery(form, data) {
  const holder = data.holder && document.getElementById(data.holder);
  const field = element(data.field);
  if (holder && field) {
    const active = document.activeElement;
    const focused = active && holder.contains(active) ? active.value : null;
    holder.replaceWith(field);
    if (focused !== null) {
      const input = [...field.querySelectorAll('input')].find((item) => item.value === focused);
      if (input) input.focus({ preventScroll: true });
    }
  }

  const summary = document.querySelector('[data-silvershop-checkout] .silvershop-checkout-summary');
  const fresh = element(data.summary);
  if (summary && fresh) {
    const details = summary.querySelector('[data-silvershop-checkout-summary]');
    const freshDetails = fresh.querySelector('[data-silvershop-checkout-summary]');
    if (details && freshDetails) freshDetails.open = details.open;
    summary.replaceWith(fresh);
  }

  const seen = form.querySelector('input[name="SilverShopCheckoutSeen"]');
  if (seen && data.seen) seen.value = data.seen;
  announce(data.message);
}

function delivery() {
  const form = document.querySelector('[data-silvershop-checkout] form[data-silvershop-checkout-delivery]');
  const url = form && form.dataset.silvershopCheckoutDelivery;
  const method = form && form.dataset.silvershopCheckoutDeliveryMethod;
  if (!url || !method || !window.fetch) return;
  const address = form.dataset.silvershopCheckoutDeliveryAddress || '';
  let timer = 0;
  let request = null;

  const send = async () => {
    if (request) request.abort();
    request = new AbortController();
    try {
      const response = await fetch(url, {
        method: 'POST',
        body: new FormData(form),
        signal: request.signal,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (response.ok) showDelivery(form, await response.json());
    } catch (error) {
      // Aborted for a newer change, or offline: the server checks the method again when the order is placed.
    }
  };
  const later = () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(send, 250);
  };

  form.addEventListener('change', (event) => {
    const name = event.target && event.target.name;
    if (name && (name === method || (address && name.startsWith(address)))) later();
  });
  // A method is shown as chosen but the order doesn't have it yet: save it, so the summary includes its cost.
  if (form.dataset.silvershopCheckoutDeliveryPending) later();
}

function account() {
  const box = document.querySelector('[data-silvershop-checkout] input[name="SilverShopCreateAccount"]');
  const section = box && box.closest('fieldset');
  if (!section) return;
  const holder = box.closest('[id$="_Holder"]');
  const apply = () => {
    [...section.children].forEach((child) => {
      if (child === holder || child.matches('legend') || !child.matches('[id$="_Holder"]')) return;
      child.hidden = !box.checked;
      child.querySelectorAll('input[type="password"]').forEach((input) => {
        input.required = box.checked;
        if (box.checked) input.setAttribute('aria-required', 'true');
        else input.removeAttribute('aria-required');
      });
    });
  };
  box.addEventListener('change', apply);
  apply();
}

function cardFields() {
  document.querySelectorAll('[data-silvershop-checkout] form').forEach((form) => {
    // Core's list: per payment method the card fields it needs.
    const lookup = form.querySelector('[data-gateways]');
    const fieldset = lookup && lookup.closest('fieldset');
    if (!fieldset) return;
    let needs = {};
    try {
      needs = JSON.parse(lookup.dataset.gateways || '{}');
    } catch (error) {
      return;
    }
    const apply = () => {
      const chosen = form.querySelector('input[name="PaymentMethod"]:checked');
      const names = (chosen && needs[chosen.value]) || [];
      // Hidden fields are left out when the form is sent, and not checked by the browser.
      fieldset.hidden = names.length === 0;
      fieldset.disabled = names.length === 0;
      fieldset.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach((control) => {
        const needed = names.includes(control.name);
        control.required = needed;
        if (needed) control.setAttribute('aria-required', 'true');
        else control.removeAttribute('aria-required');
        const holder = control.closest('[id$="_Holder"]');
        if (holder && holder !== fieldset && !holder.matches('fieldset')) holder.hidden = !needed;
      });
      fieldset.querySelectorAll('fieldset').forEach((group) => {
        group.hidden = ![...group.querySelectorAll('input, select')].some((control) => names.includes(control.name));
      });
    };
    form.addEventListener('change', (event) => {
      if (event.target && event.target.name === 'PaymentMethod') apply();
    });
    apply();
  });
}

function focusErrors() {
  // Tie each error to its field, so it is read out with the field, whatever markup the site uses.
  document.querySelectorAll('.silvershop-checkout-form__fields [aria-invalid="true"]').forEach((field) => {
    const holder = field.closest('[id$="_Holder"]');
    const message = holder && holder.querySelector('span[class~="message"], div[id$="MessageBlock"]');
    if (!message) return;
    message.id = message.id || `${field.id}_error`;
    const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    if (!ids.includes(message.id)) field.setAttribute('aria-describedby', [message.id, ...ids].join(' '));
  });

  const errors = document.querySelector('[data-silvershop-checkout-errors]');
  if (!errors) return;
  errors.addEventListener('click', (event) => {
    const link = event.target.closest('[data-silvershop-checkout-error]');
    const field = link && document.getElementById(link.dataset.silvershopCheckoutError);
    if (!field) return;
    event.preventDefault();
    // An option list has its ID on the list: go to the chosen or first option.
    const control = field.matches('input, select, textarea')
      ? field
      : field.querySelector('input:checked') || field.querySelector('input, select, textarea');
    (control || field).focus();
  });
  errors.focus();
}

if (document.querySelector('[data-silvershop-checkout]')) {
  foldSummary();
  sameBilling();
  account();
  delivery();
  cardFields();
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
