/**
 * Filters and the list they narrow, on the search page and on the category page. A ticked filter is applied at once and
 * the new list is shown without loading the page; the same for an active filter, another order and another page. The
 * address follows, so the back button and a shared link show the same list, and the new number of products is read
 * out. Beside the list the filters are always open; on a small screen a button shows them in a panel from the side, which
 * stays open while the visitor chooses.
 *
 * Without this script everything works the same with page loads: the filters have a button, the sort list too.
 */

const LISTING = '[data-silvershop-listing]';
const FILTERS = '[data-silvershop-filters]';
const FILTER_FORM = 'form[data-silvershop-filters-form]';
const FILTERS_OPEN = '[data-silvershop-filters-open]';
const PANEL = 'dialog[data-silvershop-filters-panel]';
const FILTER_INPUT = '.silvershop-filter__input';
const SORT_FORM = 'form[data-silvershop-category-sort]';
const SORT_SELECT = 'silvershop-category-sort';
const PAGES = '[data-silvershop-category-pages]';
const PRODUCTS = '[data-silvershop-category-products]';
const STEP = 100;

const status = document.querySelector('[data-silvershop-listing-status]');
let pending = null;
let shown = withoutHash(window.location.href);
let lastKey = -STEP;

function withoutHash(url) {
  const address = new URL(url, window.location.href);
  address.hash = '';
  return address.href;
}

function listing() {
  return document.querySelector(LISTING);
}

// The stylesheet says whether there is room for the filters beside the list; there they are always open.
function isBeside(filters) {
  return getComputedStyle(filters).getPropertyValue('--silvershop-filters-beside').trim() === '1';
}

function arrangeFilters() {
  const filters = document.querySelector(FILTERS);
  if (!filters) return;
  const beside = isBeside(filters);
  if (beside) {
    closePanel(false);
    filters.open = true;
  }
}

// The panel is made from the template in the filters, with the filters' own form in it, inside the list, so everything
// works in it as it does beside the list.
function openPanel({ scroll = null } = {}) {
  const region = listing();
  const filters = region && region.querySelector(FILTERS);
  const template = filters && filters.querySelector('template[data-silvershop-filters-template]');
  const form = filters && filters.querySelector(FILTER_FORM);
  if (!template || !form || region.querySelector(PANEL)) return;
  region.append(template.content.cloneNode(true));
  const panel = region.querySelector(PANEL);
  const body = panel.querySelector('[data-silvershop-filters-slot]');
  body.append(form);
  panel.addEventListener('click', (event) => {
    // On the panel itself is beside its contents: the dark page behind it.
    if (event.target === panel || event.target.closest('[data-silvershop-filters-close]')) panel.close();
  });
  panel.addEventListener('close', () => closePanel(true));
  panel.showModal();
  if (scroll === null) {
    panel.querySelector('h2').focus();
  } else {
    body.scrollTop = scroll;
  }
}

function closePanel(withFocus) {
  const region = listing();
  const panel = region && region.querySelector(PANEL);
  if (!panel) return;
  const form = panel.querySelector(FILTER_FORM);
  if (form) region.querySelector(FILTERS).append(form);
  panel.remove();
  const button = withFocus && region.querySelector(FILTERS_OPEN);
  if (button) button.focus({ preventScroll: true });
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

// What the visitor had open or folded stays so in the new list.
function keepState(old, fresh) {
  const before = old.querySelector(FILTERS);
  const after = fresh.querySelector(FILTERS);
  if (before && after) after.open = before.open;
  old.querySelectorAll('[data-silvershop-filter]').forEach((filter) => {
    const freshFilter = [...fresh.querySelectorAll('[data-silvershop-filter]')]
      .find((element) => element.dataset.silvershopFilter === filter.dataset.silvershopFilter);
    if (!freshFilter) return;
    freshFilter.open = filter.open;
    const freshMore = freshFilter.querySelector('.silvershop-filter__more');
    if (freshMore && filter.querySelector('.silvershop-filter__more[open]')) freshMore.open = true;
  });
}

// The new number of products, or why there are none, for screen readers.
function announce(fresh) {
  // With the panel open the rest of the page is silent.
  const line = fresh.querySelector('[data-silvershop-filters-status]') || status;
  if (!line) return;
  const text = fresh.querySelector('.silvershop-category-toolbar__count, .silvershop-category-empty p');
  line.textContent = '';
  if (text) window.setTimeout(() => { line.textContent = text.textContent.replace(/\s+/g, ' ').trim(); }, 100);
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
    const panel = region.querySelector(PANEL);
    const column = panel ? panel.querySelector('[data-silvershop-filters-slot]') : region.querySelector(FILTERS);
    const scroll = column ? column.scrollTop : 0;
    region.replaceWith(fresh);
    if (push) window.history.pushState({ silvershopListing: true }, '', address);
    shown = withoutHash(address);
    if (page.title) document.title = page.title;
    if (panel) {
      openPanel({ scroll });
    } else {
      arrangeFilters();
      const filters = fresh.querySelector(FILTERS);
      if (filters) filters.scrollTop = scroll;
    }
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
  if (event.target instanceof Element && event.target.closest(FILTERS_OPEN)) {
    openPanel();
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
