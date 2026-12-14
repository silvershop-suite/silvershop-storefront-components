/**
 * Filters and the list they narrow, on the search page and on the category page. A ticked filter is applied at once and
 * the new list is shown without loading the page; the same for an active filter, another order and another page. The
 * address follows, so the back button and a shared link show the same list, and the new number of products is read
 * out. Opens the filters beside the list when there is room.
 *
 * Without this script everything works the same with page loads: the filters have a button, the sort list too.
 */

const LISTING = '[data-silvershop-listing]';
const FILTERS = '[data-silvershop-filters]';
const FILTER_FORM = 'form[data-silvershop-filters-form]';
const FILTER_INPUT = '.silvershop-filter__input';
const SORT_FORM = 'form[data-silvershop-category-sort]';
const SORT_SELECT = 'silvershop-category-sort';
const PAGES = '[data-silvershop-category-pages]';
const PRODUCTS = '[data-silvershop-category-products]';
const STEP = 100;

const status = document.querySelector('[data-silvershop-listing-status]');
let pending = null;
let shown = withoutHash(window.location.href);
let wasWide = null;
let lastKey = -STEP;

function withoutHash(url) {
  const address = new URL(url, window.location.href);
  address.hash = '';
  return address.href;
}

function listing() {
  return document.querySelector(LISTING);
}

// Beside the list the filters are always open (the stylesheet then hides their button); folded above the list they
// open when asked. Only when the width changes from one to the other, so a visitor's own choice stays.
function arrangeFilters() {
  const filters = document.querySelector(FILTERS);
  const summary = filters && filters.querySelector('summary');
  if (!summary) return;
  filters.dataset.silvershopFiltersReady = '';
  const isWide = getComputedStyle(summary).display === 'none';
  if (isWide !== wasWide) {
    filters.open = isWide;
    wasWide = isWide;
  }
}

// The address a form opens, with a chosen filter's values as one comma list (`brand=5,8`), the form the search module
// reads and the links on the page use; without the script the browser sends `brand[]=5&brand[]=8`, which the server
// turns into the same. Empty values are left out.
function addressOf(form) {
  const params = new URLSearchParams();
  const lists = new Map();
  for (const element of form.elements) {
    if (!element.name || element.disabled || element.type === 'submit') continue;
    if (element.type === 'checkbox' || element.type === 'radio') {
      if (!element.checked) continue;
      if (element.matches(FILTER_INPUT) && element.name.endsWith('[]')) {
        const name = element.name.slice(0, -2);
        lists.set(name, [...(lists.get(name) || []), element.value]);
        continue;
      }
    }
    if (element.value !== '') params.append(element.name, element.value);
  }
  for (const [name, values] of lists) params.set(name, values.join(','));
  const address = new URL(form.getAttribute('action') || window.location.pathname, window.location.href);
  address.search = params.toString();
  return address.href;
}

// What the visitor had open stays open in the new list.
function keepState(old, fresh) {
  const before = old.querySelector(FILTERS);
  const after = fresh.querySelector(FILTERS);
  if (before && after) after.open = before.open;
  old.querySelectorAll('.silvershop-filter__more[open]').forEach((more) => {
    const name = more.closest('[data-silvershop-filter]')?.dataset.silvershopFilter;
    const filter = name && [...fresh.querySelectorAll('[data-silvershop-filter]')]
      .find((element) => element.dataset.silvershopFilter === name);
    const freshMore = filter && filter.querySelector('.silvershop-filter__more');
    if (freshMore) freshMore.open = true;
  });
}

// The new number of products, or why there are none, for screen readers.
function announce(fresh) {
  if (!status) return;
  const text = fresh.querySelector('.silvershop-category-toolbar__count, .silvershop-category-empty p');
  status.textContent = '';
  if (text) window.setTimeout(() => { status.textContent = text.textContent.replace(/\s+/g, ' ').trim(); }, 100);
}

function focusList(scroll) {
  const region = listing();
  const target = region && (region.querySelector(PRODUCTS) || region.querySelector('.silvershop-listing__main'));
  if (!target) return;
  if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
  if (scroll) target.scrollIntoView({ behavior: 'instant', block: 'start' });
  target.focus({ preventScroll: true });
}

// The same field in the new list; the list itself when the field is gone (a filter without products left).
function focusField(id) {
  const field = id && document.getElementById(id);
  if (field) {
    field.focus({ preventScroll: true });
  } else {
    focusList(false);
  }
}

async function load(url, { push = true, after = null } = {}) {
  const region = listing();
  if (!region) {
    window.location.assign(url);
    return;
  }
  if (pending) pending.abort();
  const request = new AbortController();
  pending = request;
  region.setAttribute('aria-busy', 'true');
  try {
    const response = await fetch(url, { credentials: 'same-origin', signal: request.signal });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const fresh = page.querySelector(LISTING);
    if (!fresh) throw new Error('No list on the page');
    if (pending !== request) return;
    pending = null;
    const address = response.redirected ? response.url : url;
    keepState(region, fresh);
    region.replaceWith(fresh);
    if (push) window.history.pushState({ silvershopListing: true }, '', address);
    shown = withoutHash(address);
    if (page.title) document.title = page.title;
    arrangeFilters();
    announce(fresh);
    if (after) after();
    // Scripts with something on the cards (wishlist, compare) find the new ones.
    document.dispatchEvent(new CustomEvent('silvershop:listing:updated', { detail: { container: fresh, url: address } }));
  } catch (error) {
    if (error.name === 'AbortError') return;
    // Whatever went wrong, the page itself shows the list.
    window.location.assign(url);
  } finally {
    region.removeAttribute('aria-busy');
  }
}

function inListing(target) {
  const region = listing();
  return region && target instanceof Element && region.contains(target);
}

// Capturing, before the category part's own script, which would load the whole page for the sort list and page numbers.
document.addEventListener('keydown', (event) => {
  if (inListing(event.target) && event.target.id === SORT_SELECT) lastKey = event.timeStamp;
}, true);

document.addEventListener('change', (event) => {
  const { target } = event;
  if (!inListing(target)) return;
  const filterForm = target.matches(FILTER_INPUT) && target.closest(FILTER_FORM);
  if (filterForm) {
    load(addressOf(filterForm), { after: () => focusField(target.id) });
    return;
  }
  const sortForm = target.id === SORT_SELECT && target.closest(SORT_FORM);
  if (sortForm) {
    event.stopPropagation();
    if (event.timeStamp - lastKey < STEP) {
      // An arrow key in the closed list chooses at every step: the visitor says when, with the button.
      sortForm.dataset.silvershopCategorySort = 'button';
      return;
    }
    load(addressOf(sortForm), { after: () => focusField(SORT_SELECT) });
  }
}, true);

document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!inListing(form) || !(form.matches(FILTER_FORM) || form.matches(SORT_FORM))) return;
  event.preventDefault();
  event.stopPropagation();
  const isSort = form.matches(SORT_FORM);
  load(addressOf(form), { after: () => (isSort ? focusField(SORT_SELECT) : focusList(false)) });
}, true);

document.addEventListener('click', (event) => {
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
    return;
  }
  const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
  if (!link || !inListing(link)) return;
  const isPage = Boolean(link.closest(PAGES));
  if (!isPage && !link.matches('[data-silvershop-listing-link]')) return;
  event.preventDefault();
  event.stopPropagation();
  load(link.href, { after: () => focusList(isPage) });
}, true);

window.addEventListener('popstate', () => {
  const address = withoutHash(window.location.href);
  if (address !== shown && listing()) load(address, { push: false, after: () => focusList(false) });
});

let queued = false;
window.addEventListener('resize', () => {
  if (queued) return;
  queued = true;
  window.requestAnimationFrame(() => {
    queued = false;
    arrangeFilters();
  });
});

arrangeFilters();
