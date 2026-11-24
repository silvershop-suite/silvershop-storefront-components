/**
 * Cart: changes quantities, removes lines and adds products without leaving the page, and opens the side cart.
 * Without this script the cart works the same, with full page loads.
 *
 * The server renders every part; this only swaps them in. After each change the document gets a
 * `silvershop:cart:updated` event with the server's answer in `event.detail`.
 */

const HEADER = 'X-Silvershop-Cart';
const PAGE = '[data-silvershop-cart-page]';
const QUANTITY = '[data-silvershop-cart-quantity]';

const settingsElement = document.getElementById('silvershop-cart-settings');
const settings = settingsElement ? JSON.parse(settingsElement.textContent) : null;
const labels = settings ? settings.labels : {};

const pending = new Map();
let queue = Promise.resolve();
let dialog = null;
let announcer = null;

const page = () => document.querySelector(PAGE);

/** The parts this page shows, for the server to render. */
function parts(withSide = false) {
  const names = [];
  if (page()) names.push('page');
  if (dialog || withSide) names.push('side');
  return names.length ? names.join(',') : 'count';
}

async function send(url, options = {}) {
  const { names = parts(), ...init } = options;
  const response = await fetch(url, {
    credentials: 'same-origin',
    ...init,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', [HEADER]: names },
  });
  let data = null;
  try { data = await response.json(); } catch (error) { data = null; }
  if (!data || typeof data.success !== 'boolean') {
    // Silverstripe answers a form that doesn't validate with a list of messages.
    const messages = Array.isArray(data) ? [...new Set(data.map((item) => item.message).filter(Boolean))] : [];
    throw Object.assign(new Error('Not a cart answer'), {
      messages,
      refused: response.status === 400 || response.status === 403,
    });
  }
  if (data.fragments) return data;
  // A refused change (and another module's form) answers without the cart: get it, keep the message.
  const cart = await (await fetch(settings.fragments, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', [HEADER]: names },
  })).json();
  return { ...cart, ...data };
}

// ---------------------------------------------------------------------------------------------------------------
// Showing the answer
// ---------------------------------------------------------------------------------------------------------------

function rememberFocus() {
  const element = document.activeElement;
  const root = element && element.closest(`${PAGE}, dialog.silvershop-cart-panel`);
  return root ? { root, key: element.dataset.silvershopCartKey || '' } : null;
}

function restoreFocus(focus) {
  if (!focus || focus.root.contains(document.activeElement)) return;
  const find = (key) => key && focus.root.querySelector(`[data-silvershop-cart-key="${CSS.escape(key)}"]`);
  const line = focus.key.split('-').pop();
  const target = find(focus.key) || find(`quantity-${line}`) || focus.root.querySelector('[data-silvershop-cart-heading]');
  if (target) target.focus({ preventScroll: true });
}

function announce(text) {
  if (!text) return;
  if (!announcer) {
    announcer = document.createElement('div');
    announcer.className = 'silvershop-ui-hidden-text';
    announcer.setAttribute('role', 'status');
  }
  announcer.textContent = '';
  (dialog && dialog.open ? dialog : document.body).append(announcer);
  window.setTimeout(() => { announcer.textContent = text; }, 100);
}

function showError(text) {
  const root = dialog && dialog.open ? dialog : page();
  const element = root && root.querySelector('[data-silvershop-cart-error]');
  if (!element) return;
  element.textContent = text;
  element.hidden = !text;
}

function setBusy(busy) {
  [page(), dialog].forEach((element) => {
    if (element) element.toggleAttribute('aria-busy', busy);
    if (element && busy) element.setAttribute('aria-busy', 'true');
  });
}

function apply(data) {
  const focus = rememberFocus();
  const fragments = data.fragments || {};
  if (fragments.page !== undefined && page()) page().innerHTML = fragments.page;
  if (fragments.side !== undefined && dialog) dialog.innerHTML = fragments.side;
  document.querySelectorAll('[data-silvershop-cart-count]').forEach((element) => {
    element.textContent = data.count ? String(data.count) : '';
    element.hidden = !data.count;
  });
  restoreFocus(focus);
  document.dispatchEvent(new CustomEvent('silvershop:cart:updated', { detail: data }));
}

// ---------------------------------------------------------------------------------------------------------------
// Changing the cart
// ---------------------------------------------------------------------------------------------------------------

/** One change after the other, so answers can't overtake each other. */
function change(url) {
  queue = queue.then(async () => {
    setBusy(true);
    try {
      const data = await send(url);
      // A newer quantity is already waiting: its answer follows, don't flash this one.
      if (pending.size === 0) apply(data);
      if (data.success) {
        announce(`${labels.updated}. ${data.countLabel}`);
      } else {
        showError(data.message || labels.error);
      }
    } catch (error) {
      // An expired session: the cart page has a fresh one. Anything else: the same link without the script.
      window.location.assign(error.refused ? settings.cart : url);
    } finally {
      setBusy(false);
    }
  });
}

function quantityUrl(input) {
  const url = new URL(input.dataset.silvershopCartQuantity, document.baseURI);
  url.searchParams.set(input.dataset.silvershopCartParameter, input.value);
  return url.toString();
}

function commit(input) {
  const value = Number.parseFloat(input.value);
  const minimum = Number.parseFloat(input.min) || 0;
  if (Number.isNaN(value) || value < minimum || value <= 0) {
    input.value = input.defaultValue;
    return;
  }
  const key = input.dataset.silvershopCartKey;
  window.clearTimeout(pending.get(key));
  pending.delete(key);
  if (input.value === input.defaultValue) return;
  // Sent: the change event that follows when the input is replaced must not send it again.
  input.defaultValue = input.value;
  change(quantityUrl(input));
}

function step(control) {
  const line = control.closest('[data-silvershop-cart-line]');
  const input = line && line.querySelector(QUANTITY);
  if (!input) return false;
  const key = input.dataset.silvershopCartKey;
  const next = (Number.parseInt(input.value, 10) || 0) + Number.parseInt(control.dataset.silvershopCartStep, 10);
  input.value = String(Math.max(Number.parseInt(input.min, 10) || 1, next));
  window.clearTimeout(pending.get(key));
  pending.set(key, window.setTimeout(() => commit(input), 350));
  return true;
}

/** Apply or remove a discount code: the form answers with a redirect (done) or a list of messages (refused). */
async function coupon(form, submitter) {
  setBusy(true);
  try {
    const response = await fetch(form.action, {
      method: 'POST',
      body: new FormData(form, submitter),
      credentials: 'same-origin',
      redirect: 'manual',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (response.type === 'opaqueredirect') {
      apply(await send(settings.fragments));
      announce(labels.updated);
      return;
    }
    const messages = await response.json();
    if (!Array.isArray(messages) || !messages.length) throw new Error('Not a form answer');
    const box = form.closest('[data-silvershop-cart-coupon]');
    const error = box.querySelector('[data-silvershop-cart-coupon-error]');
    const input = box.querySelector('[data-silvershop-cart-key="coupon"]');
    error.textContent = [...new Set(messages.map((item) => item.message).filter(Boolean))].join(' ') || labels.error;
    error.hidden = false;
    input.setAttribute('aria-invalid', 'true');
    input.focus();
  } catch (error) {
    form.dataset.silvershopCartNative = 'true';
    form.requestSubmit(submitter || undefined);
  } finally {
    setBusy(false);
  }
}

// ---------------------------------------------------------------------------------------------------------------
// Side cart
// ---------------------------------------------------------------------------------------------------------------

function createDialog() {
  dialog = document.createElement('dialog');
  dialog.className = 'silvershop-ui silvershop-cart-panel';
  dialog.setAttribute('aria-label', labels.title);
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
  document.body.append(dialog);
}

async function openSideCart(data = null) {
  if (!dialog) createDialog();
  if (data) {
    apply(data);
  } else {
    const loading = document.createElement('p');
    loading.className = 'silvershop-cart-panel__loading';
    loading.textContent = labels.loading;
    dialog.replaceChildren(loading);
  }
  if (!dialog.open) dialog.showModal();
  if (data) {
    if (data.added) {
      const text = labels.added.replace('{title}', data.added);
      const element = dialog.querySelector('[data-silvershop-cart-added]');
      if (element) {
        element.textContent = text;
        element.hidden = false;
      }
      announce(text);
    }
    return;
  }
  try {
    apply(await send(settings.fragments, { names: parts(true) }));
    const close = dialog.querySelector('[data-silvershop-cart-close]');
    if (close) close.focus();
  } catch (error) {
    window.location.assign(settings.cart);
  }
}

// ---------------------------------------------------------------------------------------------------------------
// Adding a product
// ---------------------------------------------------------------------------------------------------------------

function showFormError(form, text) {
  let box = form.querySelector('[data-silvershop-cart-form-error]');
  if (!box) {
    box = document.createElement('div');
    box.className = 'silvershop-ui';
    box.dataset.silvershopCartFormError = 'true';
    box.setAttribute('role', 'alert');
    form.append(box);
  }
  const message = document.createElement('p');
  message.className = 'silvershop-ui-message silvershop-ui-message--bad';
  message.textContent = text;
  box.replaceChildren(message);
}

async function add(form, submitter) {
  if (submitter) submitter.setAttribute('aria-disabled', 'true');
  try {
    const data = await send(form.action, {
      method: 'POST',
      body: new FormData(form, submitter),
      names: parts(settings.sideCart),
    });
    if (!data.success) {
      apply(data);
      showFormError(form, data.message || labels.error);
      return;
    }
    form.querySelector('[data-silvershop-cart-form-error]')?.remove();
    if (settings.sideCart) {
      await openSideCart(data);
    } else {
      apply(data);
      announce(labels.added.replace('{title}', data.added || ''));
      window.location.assign(settings.cart);
    }
  } catch (error) {
    if (error.messages && error.messages.length) {
      showFormError(form, error.messages.join(' '));
      return;
    }
    // Not an answer of ours (another form, an expired session): let the browser send it and show the server's page.
    form.dataset.silvershopCartNative = 'true';
    form.requestSubmit(submitter || undefined);
  } finally {
    if (submitter) submitter.removeAttribute('aria-disabled');
  }
}

// ---------------------------------------------------------------------------------------------------------------
// Events, on the document: the parts are replaced all the time
// ---------------------------------------------------------------------------------------------------------------

function onClick(event) {
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  const target = event.target instanceof Element ? event.target : null;
  if (!target) return;

  const open = target.closest('[data-silvershop-cart-open]');
  if (open && settings.sideCart && !page()) {
    event.preventDefault();
    openSideCart();
    return;
  }
  if (target.closest('[data-silvershop-cart-close]') && dialog) {
    dialog.close();
    return;
  }
  const control = target.closest('[data-silvershop-cart-step]');
  if (control) {
    if (step(control)) event.preventDefault();
    return;
  }
  const remove = target.closest('[data-silvershop-cart-remove]');
  if (remove) {
    event.preventDefault();
    change(remove.href);
  }
}

function onChange(event) {
  if (event.target instanceof HTMLInputElement && event.target.matches(QUANTITY)) commit(event.target);
}

function onKeydown(event) {
  if (event.key === 'Enter' && event.target instanceof HTMLInputElement && event.target.matches(QUANTITY)) {
    event.preventDefault();
    commit(event.target);
  }
}

function onSubmit(event) {
  const form = event.target;
  if (!(form instanceof HTMLFormElement)) return;
  const isCoupon = form.closest('[data-silvershop-cart-coupon]') !== null;
  if (!isCoupon && !form.matches('[data-silvershop-cart-add]')) return;
  if (form.dataset.silvershopCartNative) {
    delete form.dataset.silvershopCartNative;
    return;
  }
  if (event.submitter && event.submitter.getAttribute('aria-disabled') === 'true') {
    event.preventDefault();
    return;
  }
  event.preventDefault();
  if (isCoupon) coupon(form, event.submitter);
  else add(form, event.submitter);
}

if (settings) {
  document.addEventListener('click', onClick);
  document.addEventListener('change', onChange);
  document.addEventListener('keydown', onKeydown);
  document.addEventListener('submit', onSubmit);
  // Back to a page kept by the browser: its cart may be old.
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) send(settings.fragments).then(apply).catch(() => {});
  });
}
