/**
 * Compare: chooses and removes products without leaving the page, and shows the bar at the bottom of the window with what
 * was chosen. On the compare page also: the products that stay in view while scrolling, steps to the products that don't
 * fit, groups that close and a link to copy. Without this script every choice opens the compare page.
 *
 * The choice is in the visitor's session and the server renders every piece; this only swaps them in. The browser keeps the
 * last choice the server gave, to notice a page from a cache that shows another one.
 *
 * For a site: after each change the document gets a `silvershop:compare:updated` event with the server's answer in
 * `event.detail` (ids, message). A site that shows the message itself calls preventDefault(), else it is read out.
 */

const HEADER = 'X-Silvershop-Compare';
const TRAY = '[data-silvershop-compare-tray]';
const PAGE = '[data-silvershop-compare-page]';
const TOGGLE = '[data-silvershop-compare-toggle]';
const CHOICE_KEY = 'silvershop-compare';
const SMALL_KEY = 'silvershop-compare-small';

const settings = JSON.parse(document.getElementById('silvershop-compare-settings').textContent);
const find = (selector, root = document) => root.querySelector(selector);
const all = (selector, root = document) => [...root.querySelectorAll(selector)];

let chosen = find(TRAY)?.dataset.silvershopCompareIds ?? '';
let waiting = 0;
let queue = Promise.resolve();
let announcer = null;
let noticeTimer = 0;

// ---------------------------------------------------------------------------------------------------------------
// What the browser keeps
// ---------------------------------------------------------------------------------------------------------------

/** Null when storage is off: then the page shows what the server rendered. */
function remembered() {
  try { return window.localStorage.getItem(CHOICE_KEY) || ''; } catch (error) { return null; }
}

function remember() {
  try {
    if (chosen) window.localStorage.setItem(CHOICE_KEY, chosen);
    else window.localStorage.removeItem(CHOICE_KEY);
  } catch (error) { /* Storage is off. */ }
}

function isSmall() {
  try { return window.sessionStorage.getItem(SMALL_KEY) === '1'; } catch (error) { return false; }
}

function setSmall(value) {
  try {
    if (value) window.sessionStorage.setItem(SMALL_KEY, '1');
    else window.sessionStorage.removeItem(SMALL_KEY);
  } catch (error) { /* Storage is off: only on this page. */ }
  find(TRAY)?.toggleAttribute('data-silvershop-compare-is-small', value);
}

// ---------------------------------------------------------------------------------------------------------------
// Showing the answer
// ---------------------------------------------------------------------------------------------------------------

function parse(html) {
  const template = document.createElement('template');
  template.innerHTML = html;
  return template.content.firstElementChild;
}

/** New content in the same place: what was open, ticked, scrolled or had the focus stays so. */
function swap(element, fresh) {
  const keys = new Map(all('[data-silvershop-compare-key]', element).map((item) => [item.dataset.silvershopCompareKey, item]));
  const left = scroller(element)?.scrollLeft || 0;
  const hadFocus = element.contains(document.activeElement) && document.activeElement !== element;
  element.innerHTML = fresh.innerHTML;
  all('[data-silvershop-compare-key]', element).forEach((item) => {
    const old = keys.get(item.dataset.silvershopCompareKey);
    if (!old) return;
    if (item.type === 'checkbox') item.checked = old.checked;
    else item.setAttribute('aria-expanded', old.getAttribute('aria-expanded'));
  });
  if (scroller(element)) scroller(element).scrollLeft = left;
  if (hadFocus) find('[data-silvershop-compare-heading]', element)?.focus({ preventScroll: true });
}

function showTray(html) {
  const fresh = parse(html);
  let tray = find(TRAY);
  if (!tray) {
    // Not in the site's own pages: add it, out of view, so it slides in.
    tray = fresh.cloneNode(false);
    tray.dataset.silvershopCompareIds = '';
    document.body.append(tray);
    tray.getBoundingClientRect();
  }
  // When the last one goes the tray leaves as it was.
  if (fresh.dataset.silvershopCompareIds) swap(tray, fresh);
  tray.dataset.silvershopCompareIds = fresh.dataset.silvershopCompareIds;
  window.clearTimeout(noticeTimer);
  noticeTimer = window.setTimeout(() => find('[data-silvershop-compare-notice]', tray)?.remove(), 6000);
}

function showToggles() {
  const ids = chosen.split(',');
  all(TOGGLE).forEach((button) => {
    button.setAttribute('aria-pressed', String(ids.includes(button.dataset.silvershopCompareToggle)));
  });
}

function announce(text) {
  if (!announcer) {
    announcer = document.createElement('div');
    announcer.className = 'silvershop-ui-hidden-text';
    announcer.setAttribute('role', 'status');
    document.body.append(announcer);
  }
  announcer.textContent = '';
  window.setTimeout(() => { announcer.textContent = text; }, 100);
}

function tell(detail) {
  const event = new CustomEvent('silvershop:compare:updated', { detail, cancelable: true });
  if (document.dispatchEvent(event) && detail.message) announce(detail.message);
}

function apply(data) {
  chosen = data.ids;
  remember();
  showTray(data.pieces.tray);
  const page = find(PAGE);
  if (page && data.pieces.page) {
    swap(page, parse(data.pieces.page));
    setUpPage();
  }
}

// ---------------------------------------------------------------------------------------------------------------
// Changing the choice
// ---------------------------------------------------------------------------------------------------------------

async function request(url) {
  const response = await fetch(url, {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      [HEADER]: find(PAGE) ? 'tray,page' : 'tray',
    },
  });
  return response.json();
}

/** One after the other, so answers can't overtake each other. */
function ask(url) {
  waiting += 1;
  queue = queue.then(async () => {
    let data = { ids: chosen, message: settings.labels.error };
    try {
      data = await request(url);
      apply(data);
      if (data.refused === 'missing') data.message = settings.labels.error;
    } catch (error) { /* The buttons go back to what the server last said. */ }
    waiting -= 1;
    // A button that was pressed in the meantime has its own answer coming.
    if (waiting === 0) showToggles();
    tell(data);
    return data;
  });
  return queue;
}

function toggle(button) {
  const id = button.dataset.silvershopCompareToggle;
  const isAdding = button.getAttribute('aria-pressed') !== 'true';
  const url = new URL(settings.link, document.baseURI);
  url.pathname = `${url.pathname.replace(/\/$/, '')}/${isAdding ? 'add' : 'remove'}/${id}`;
  all(TOGGLE).filter((other) => other.dataset.silvershopCompareToggle === id).forEach((other) => {
    other.setAttribute('aria-pressed', String(isAdding));
  });
  if (isAdding) setSmall(false);
  ask(url);
}

/** A page from a cache, or one the browser kept, can show another choice than this visitor's. */
function check() {
  const known = remembered();
  if (known !== null && known !== chosen) ask(settings.link);
}

// ---------------------------------------------------------------------------------------------------------------
// The compare page
// ---------------------------------------------------------------------------------------------------------------

function scroller(root = document) {
  return find('[data-silvershop-compare-scroll]', root);
}

/** Above the columns of the table, also while those scroll sideways. */
function placeBar() {
  const scroll = scroller();
  const bar = find('[data-silvershop-compare-bar]');
  if (!scroll || !bar) return;
  const inner = bar.firstElementChild;
  const [label, list] = inner.children;
  const box = scroll.getBoundingClientRect();
  const [first, ...columns] = [...scroll.querySelector('tr').cells].map((cell) => cell.getBoundingClientRect().width);
  inner.style.marginLeft = `${box.left}px`;
  inner.style.width = `${box.width}px`;
  label.style.width = `${first}px`;
  [...list.children].forEach((item, index) => { item.style.width = `${columns[index]}px`; });
  list.style.translate = `${-scroll.scrollLeft}px 0`;
}

/** Only while the products' own heads are out of view and there are still rows to read. */
function showBar() {
  const scroll = scroller();
  const bar = find('[data-silvershop-compare-bar]');
  if (!scroll || !bar) return;
  const top = Number.parseFloat(window.getComputedStyle(bar).top) || 0;
  const head = scroll.querySelector('thead').getBoundingClientRect();
  const table = scroll.getBoundingClientRect();
  bar.toggleAttribute('data-silvershop-compare-visible', head.bottom < top + 4 && table.bottom > top + 140);
}

function showSteps() {
  const scroll = scroller();
  if (!scroll) return;
  const end = scroll.scrollWidth - scroll.clientWidth;
  scroll.toggleAttribute('data-silvershop-compare-scrolled', scroll.scrollLeft > 2);
  find('[data-silvershop-compare-head]').toggleAttribute('data-silvershop-compare-overflows', end > 2);
  all('[data-silvershop-compare-step]').forEach((step) => {
    const isAtEnd = step.dataset.silvershopCompareStep === '1' ? scroll.scrollLeft >= end - 2 : scroll.scrollLeft <= 2;
    step.setAttribute('aria-disabled', String(isAtEnd));
  });
}

function measure() {
  placeBar();
  showBar();
  showSteps();
}

const sizes = new ResizeObserver(measure);

function setUpPage() {
  sizes.disconnect();
  const scroll = scroller();
  if (!scroll) return;
  sizes.observe(scroll);
  scroll.addEventListener('scroll', () => { placeBar(); showSteps(); }, { passive: true });
  find('[data-silvershop-compare-share]').hidden = false;
}

function step(button) {
  const scroll = scroller();
  const column = scroll.querySelector('tr').cells[1];
  scroll.scrollBy({ left: Number(button.dataset.silvershopCompareStep) * column.offsetWidth, behavior: 'smooth' });
}

async function copy(text) {
  // Only there on a secure address
  if (navigator.clipboard) return navigator.clipboard.writeText(text);
  const field = document.createElement('textarea');
  field.value = text;
  document.body.append(field);
  field.select();
  const isCopied = document.execCommand('copy');
  field.remove();
  if (!isCopied) throw new Error('Not copied');
  return undefined;
}

async function share(button) {
  const text = find('[data-silvershop-compare-share-text]', button);
  text.dataset.text ??= text.textContent;
  try {
    await copy(button.dataset.silvershopCompareShare);
    text.textContent = settings.labels.copied;
  } catch (error) {
    text.textContent = settings.labels.error;
  }
  button.focus();
  announce(text.textContent);
  window.setTimeout(() => { text.textContent = text.dataset.text; }, 2500);
}

// ---------------------------------------------------------------------------------------------------------------

document.addEventListener('submit', (event) => {
  const button = find(TOGGLE, event.target);
  if (!button) return;
  event.preventDefault();
  toggle(button);
});

document.addEventListener('click', (event) => {
  const isPlain = event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
  const closest = (name) => event.target.closest(`[data-silvershop-compare-${name}]`);
  if (!isPlain) return;
  if (closest('change')) {
    event.preventDefault();
    ask(closest('change').href);
  } else if (closest('small')) {
    setSmall(closest('small').dataset.silvershopCompareSmall === '1');
    all('[data-silvershop-compare-small]').find((button) => button.offsetParent)?.focus();
  } else if (closest('step')) {
    step(closest('step'));
  } else if (closest('share')) {
    share(closest('share'));
  } else if (closest('key')?.hasAttribute('aria-expanded')) {
    const group = closest('key');
    group.setAttribute('aria-expanded', String(group.getAttribute('aria-expanded') !== 'true'));
  }
});

window.addEventListener('scroll', showBar, { passive: true });
window.addEventListener('pageshow', (event) => { if (event.persisted) check(); });
// Cards that came in later, with another page or filter
document.addEventListener('silvershop:listing:updated', showToggles);

setSmall(isSmall());
setUpPage();
check();
if (waiting === 0) showToggles();
