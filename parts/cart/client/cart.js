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
const COUNT = '[data-silvershop-cart-count]';
const COUNT_KEY = 'silvershop-cart-count';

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

async function request(url, names, init = {}) {
  const response = await fetch(url, {
    credentials: 'same-origin',
    ...init,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', [HEADER]: names },
  });
  const text = await response.text();
  let data = null;
  try { data = JSON.parse(text); } catch (error) { data = null; }
  return { response, text, data, ours: Boolean(data) && typeof data.success === 'boolean' };
}

async function send(url, options = {}) {
  const { names = parts(), ...init } = options;
  const { response, text, data, ours } = await request(url, names, init);
  if (ours && data.fragments) return data;
  if (response.type === 'opaqueredirect') return { redirected: true };
  // Silverstripe answers a form that doesn't validate with a list of messages.
  const messages = Array.isArray(data) ? [...new Set(data.map((item) => item.message).filter(Boolean))] : [];
  // Another module's cart action answers "1" (done) or nothing at all (refused).
  const refused = response.status === 400 || response.status === 403 || (response.ok && text.trim() === '');
  if (!ours && (!response.ok || refused || messages.length)) {
    throw Object.assign(new Error('Refused'), { messages, refused, status: response.status });
  }
  // Done, or refused with a reason, but without the cart in the answer: get it.
  const { data: cart } = await request(settings.fragments, names);
  return { ...cart, ...(ours ? data : {}), ...(text.trim() === '1' ? { messageType: 'good' } : {}) };
}

/** A cached page holds the security token of someone else: ask for this visitor's. */
async function freshToken() {
  const { data } = await request(settings.fragments, 'token');
  return data.token;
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

/** The browser keeps the last count the server gave, to notice a page that shows another one. */
function rememberCount(count) {
  try {
    if (count) window.localStorage.setItem(COUNT_KEY, String(count));
    else window.localStorage.removeItem(COUNT_KEY);
  } catch (error) { /* Storage is off: the page shows what the server rendered. */ }
}

function rememberedCount() {
  try { return Number(window.localStorage.getItem(COUNT_KEY)) || 0; } catch (error) { return null; }
}

/** A cached page has the count of when it was cached. Only then, ask for this visitor's. */
function checkCount() {
  const element = document.querySelector(COUNT);
  const remembered = rememberedCount();
  if (!element || remembered === null || remembered === (Number(element.textContent) || 0)) return;
  send(settings.fragments, { names: 'count' }).then(apply).catch(() => {});
}

function apply(data) {
  const focus = rememberFocus();
  const fragments = data.fragments || {};
  if (fragments.page !== undefined && page()) page().innerHTML = fragments.page;
  if (fragments.side !== undefined && dialog) dialog.innerHTML = fragments.side;
  document.querySelectorAll(COUNT).forEach((element) => {
    element.textContent = data.count ? String(data.count) : '';
    element.hidden = !data.count;
  });
  rememberCount(data.count);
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
      // The cart page has a fresh session and shows what is really in the cart.
      window.location.assign(settings.cart);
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

/** The note under a quantity the cart didn't take. */
function noteFor(input) {
  return document.getElementById(`silvershop-cart-${input.dataset.silvershopCartKey}-note`);
}

function clearNote(input) {
  const note = noteFor(input);
  if (!note) return;
  const ids = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== note.id);
  if (ids.length) input.setAttribute('aria-describedby', ids.join(' '));
  else input.removeAttribute('aria-describedby');
  note.remove();
}

/** A quantity below the minimum (0, or nothing): back to what is in the cart, and say so at the line. */
function refuse(input) {
  input.value = input.defaultValue;
  const minimum = Math.max(1, Number.parseInt(input.min, 10) || 1);
  const text = (labels.minimum || '').replace('{minimum}', String(minimum));
  if (!text) return;
  let note = noteFor(input);
  if (!note) {
    note = document.createElement('p');
    note.className = 'silvershop-cart-line__note';
    note.id = `silvershop-cart-${input.dataset.silvershopCartKey}-note`;
    (input.closest('.silvershop-ui-quantity') || input).after(note);
    const ids = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    input.setAttribute('aria-describedby', [...ids, note.id].join(' '));
  }
  note.textContent = text;
  announce(text);
}

function commit(input) {
  const value = Number.parseFloat(input.value);
  const minimum = Number.parseFloat(input.min) || 0;
  // An amount by measure ("1,5") is read by the server, which says what is wrong with it.
  const isMeasure = input.type === 'text';
  if (isMeasure ? !input.value.trim() : Number.isNaN(value) || value < minimum || value <= 0) {
    if (isMeasure) input.value = input.defaultValue;
    else refuse(input);
    return;
  }
  clearNote(input);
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

/** Browsers disagree on what a dialog focuses when it opens. */
function focusClose() {
  const close = dialog.querySelector('[data-silvershop-cart-close]');
  if (close) close.focus();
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
    focusClose();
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
    focusClose();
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

/** Whether a form has the security token of someone else. */
function hasOtherToken(form, token) {
  const sent = [new URL(form.action, document.baseURI).searchParams.get(token.name), form.elements.namedItem(token.name)?.value];
  return sent.some((value) => value && value !== token.value);
}

function post(form, submitter, token = null) {
  const url = new URL(form.action, document.baseURI);
  const body = new FormData(form, submitter);
  if (token) {
    if (url.searchParams.has(token.name)) url.searchParams.set(token.name, token.value);
    if (body.has(token.name)) body.set(token.name, token.value);
  }
  // A redirect isn't followed: the message for the customer is on that page, and it is only shown once.
  return send(url, { method: 'POST', body, names: parts(settings.sideCart), redirect: 'manual' });
}

async function add(form, submitter) {
  if (submitter) submitter.setAttribute('aria-disabled', 'true');
  try {
    let data;
    try {
      data = await post(form, submitter);
    } catch (error) {
      if (!error.refused || error.messages.length) throw error;
      data = await post(form, submitter, await freshToken());
    }
    if (data.redirected) {
      // Silverstripe answers a form with someone else's token with the page again: then nothing was added yet.
      const token = await freshToken();
      if (hasOtherToken(form, token)) data = await post(form, submitter, token);
    }
    if (data.redirected) {
      // Another module's answer, like a bundle with a wrong choice: only the page itself says what happened. Not sent
      // again, that could add the product twice.
      window.location.reload();
      return;
    }
    if (!data.success) {
      apply(data);
      showFormError(form, data.message || labels.error);
      return;
    }
    form.querySelector('[data-silvershop-cart-form-error]')?.remove();
    // Core's forms answer with the product's title; a plain form carries it itself.
    const title = form.dataset.silvershopCartAdd;
    if (!data.added && title !== 'true' && data.messageType === 'good') data.added = title;
    if (settings.sideCart) {
      await openSideCart(data);
    } else {
      apply(data);
      announce(labels.added.replace('{title}', data.added || ''));
      window.location.assign(settings.cart);
    }
  } catch (error) {
    // Only what the server refused may be sent again; anything else could add the product twice.
    if (error.refused && !error.messages.length) {
      form.dataset.silvershopCartNative = 'true';
      form.requestSubmit(submitter || undefined);
      return;
    }
    showFormError(form, (error.messages || []).join(' ') || labels.error);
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

function onInput(event) {
  if (event.target instanceof HTMLInputElement && event.target.matches(QUANTITY)) clearNote(event.target);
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
  document.addEventListener('input', onInput);
  document.addEventListener('keydown', onKeydown);
  document.addEventListener('submit', onSubmit);
  // Back to a page kept by the browser: its cart may be old.
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) send(settings.fragments).then(apply).catch(() => {});
  });
  checkCount();
}
