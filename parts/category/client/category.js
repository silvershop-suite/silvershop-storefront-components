/**
 * Category page: opens the page in the chosen order right away, and opens another page or order at the products instead of
 * at the top. Without this script the sort list has a button and everything works the same.
 */

const STEP = 100;
const AT_PRODUCTS = 'silvershop-category-at-products';

const form = document.querySelector('form[data-silvershop-category-sort]');
const pages = document.querySelector('[data-silvershop-category-pages]');
const products = document.querySelector('[data-silvershop-category-products]');

// Not with an anchor in the address: site scripts often do something of their own with those.
function openAtProducts() {
  try { window.sessionStorage.setItem(AT_PRODUCTS, window.location.pathname); } catch (error) { /* Opens at the top. */ }
}

function isOpenedAtProducts() {
  try {
    const path = window.sessionStorage.getItem(AT_PRODUCTS);
    window.sessionStorage.removeItem(AT_PRODUCTS);
    return path === window.location.pathname;
  } catch (error) {
    return false;
  }
}

if (form) {
  const select = form.elements.namedItem('sort');
  let lastKey = -STEP;

  select.addEventListener('keydown', (event) => {
    lastKey = event.timeStamp;
  });

  select.addEventListener('change', (event) => {
    if (event.timeStamp - lastKey < STEP) {
      // An arrow key in the closed list chooses at every step: the customer says when, with the button.
      form.dataset.silvershopCategorySort = 'button';
    } else {
      form.requestSubmit();
    }
  });

  form.addEventListener('submit', openAtProducts);

  // Back to this page: the list shows the order of the products again, not the one chosen last.
  window.addEventListener('pageshow', () => {
    form.reset();
    form.dataset.silvershopCategorySort = '';
  });
}

if (pages) {
  pages.addEventListener('click', (event) => {
    const isNewTab = event.metaKey || event.ctrlKey || event.shiftKey;
    if (event.target.closest('a') && !isNewTab) openAtProducts();
  });
}

if (products && isOpenedAtProducts()) {
  // After two frames the height of the site's sticky header is known (base/client/sticky.js).
  requestAnimationFrame(() => requestAnimationFrame(() => {
    products.scrollIntoView({ behavior: 'instant' });
    products.focus({ preventScroll: true });
  }));
}
