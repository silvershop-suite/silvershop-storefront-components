/**
 * Product page: the price, photo, code, button and the lines below it (how many are left) follow the chosen size or
 * colour, plus and minus for the quantity, and photos that enlarge. Without this script the same choices can be made and
 * bought; the server checks them either way.
 *
 * The prices and texts come from the server (data-silvershop-product-variations on the form), none of it is about the visitor.
 */

const product = document.querySelector('[data-silvershop-product]');
const find = (selector) => product.querySelector(selector);

// ---------------------------------------------------------------------------------------------------------------
// Photos
// ---------------------------------------------------------------------------------------------------------------

/** A strip of photos that each fill it: which one is in view, and go to another. */
function photoStrip(element) {
  const current = () => (element.clientWidth ? Math.round(Math.abs(element.scrollLeft) / element.clientWidth) : 0);
  const show = (index, behavior = 'auto') => {
    const item = element.children[Math.max(0, Math.min(index, element.children.length - 1))];
    if (item) element.scrollTo({ left: item.offsetLeft, behavior });
  };
  return { element, current, show };
}

function setUpPhotos() {
  const element = find('[data-silvershop-product-strip]');
  if (!element) return () => {};
  const strip = photoStrip(element);
  const links = [...element.querySelectorAll('a')];
  const thumbs = [...product.querySelectorAll('[data-silvershop-product-thumb]')];

  const mark = () => {
    const index = strip.current();
    // With the keyboard: the photo in view, then the small ones to go to another.
    links.forEach((link, number) => { link.tabIndex = number === index ? 0 : -1; });
    thumbs.forEach((thumb, number) => {
      if ((number === index) === thumb.hasAttribute('aria-current')) return;
      thumb.toggleAttribute('aria-current');
      if (number !== index) return;
      thumb.setAttribute('aria-current', 'true');
      // Not scrollIntoView: that moves the page too.
      const item = thumb.parentElement;
      const list = item.parentElement;
      list.scrollTo({ left: item.offsetLeft - (list.clientWidth - item.offsetWidth) / 2 });
    });
  };
  element.addEventListener('scroll', mark, { passive: true });
  thumbs.forEach((thumb, number) => {
    thumb.addEventListener('click', (event) => {
      if (isNewTab(event)) return;
      event.preventDefault();
      strip.show(number);
    });
  });
  setUpZoom(strip);
  mark();

  return strip.show;
}

function setUpZoom(photos) {
  const dialog = find('[data-silvershop-product-zoom]');
  const links = [...product.querySelectorAll('[data-silvershop-product-enlarge]')];
  if (!dialog) return;
  const strip = photoStrip(dialog.querySelector('[data-silvershop-product-zoom-strip]'));
  const steps = [...dialog.querySelectorAll('[data-silvershop-product-zoom-step]')];
  let last = 0;

  const mark = () => {
    if (!dialog.open) return;
    last = strip.current();
    steps.forEach((button) => {
      const next = last + Number(button.dataset.silvershopProductZoomStep);
      button.setAttribute('aria-disabled', String(next < 0 || next >= links.length));
    });
  };
  const fill = () => {
    strip.element.replaceChildren(...links.map((link) => {
      const item = document.createElement('li');
      item.className = 'silvershop-product-zoom__item';
      const image = document.createElement('img');
      image.className = 'silvershop-product-zoom__image';
      image.loading = 'lazy';
      image.alt = link.querySelector('img').alt;
      image.src = link.href;
      item.append(image);
      return item;
    }));
  };
  const step = (direction) => strip.show(strip.current() + direction);

  links.forEach((link, index) => {
    link.addEventListener('click', (event) => {
      if (isNewTab(event)) return;
      event.preventDefault();
      if (!strip.element.children.length) fill();
      dialog.showModal();
      dialog.querySelector('[data-silvershop-product-zoom-close]').focus();
      strip.show(index, 'instant');
      mark();
    });
  });
  strip.element.addEventListener('scroll', mark, { passive: true });
  dialog.addEventListener('click', (event) => {
    const button = event.target.closest('[data-silvershop-product-zoom-step]');
    if (button) step(Number(button.dataset.silvershopProductZoomStep));
    else if (!event.target.closest('img')) dialog.close();
  });
  dialog.addEventListener('keydown', (event) => {
    const direction = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
    if (!direction) return;
    event.preventDefault();
    step(direction);
  });
  // Back on the page at the photo that was last in view; a closed dialog has no size to measure.
  dialog.addEventListener('close', () => {
    photos.show(last, 'instant');
    links[last].focus({ preventScroll: true });
  });
}

function isNewTab(event) {
  return event.metaKey || event.ctrlKey || event.shiftKey;
}

// ---------------------------------------------------------------------------------------------------------------
// Choices
// ---------------------------------------------------------------------------------------------------------------

function setUpChoices(form, announce, showPhoto) {
  const { variations, labels } = JSON.parse(form.dataset.silvershopProductVariations);
  const choices = [...form.querySelectorAll('[data-silvershop-product-choice]')];
  const buy = form.querySelector('[data-silvershop-product-buy]');
  const prices = [...product.querySelectorAll('[data-silvershop-product-price]')];
  const code = find('[data-silvershop-product-code]');
  const productCode = code ? code.textContent : '';
  const oldPrice = find('[data-silvershop-product-old-price]');
  const productOldPrice = oldPrice && !oldPrice.hidden ? oldPriceValue(oldPrice).textContent : '';
  // What depends on the choice, like how many are left; with what is true for the product as a whole.
  const facts = [...product.querySelectorAll('[data-silvershop-product-fact]')].map((element) => {
    const text = element.querySelector('[data-silvershop-product-fact-text]') || element;
    return { element, text, type: element.dataset.silvershopProductFact, productText: text.textContent.trim() };
  });

  const chosen = () => choices.map((choice) => Number(choice.querySelector('input:checked, select')?.value) || 0);
  const withValues = (values) => variations.filter((variation) => (
    values.every((value) => !value || variation.values.includes(value))
  ));
  const stateOf = (matches) => {
    if (!matches.length) return 'missing';
    return matches.every((variation) => variation.soldOut) ? 'soldOut' : '';
  };

  /** Values that don't go with the other choices, or are sold out with them. They can still be chosen. */
  const markValues = (values) => {
    choices.forEach((choice, position) => {
      choice.querySelectorAll('input, option').forEach((input) => {
        if (!input.value) return;
        markValue(input, stateOf(withValues(values.with(position, Number(input.value)))), labels);
      });
    });
  };

  /** "From" while the choices so far leave more than one price, then the exact one. */
  const showPrice = (matches) => {
    const left = matches.length ? matches : variations;
    const lowest = left.reduce((low, variation) => (variation.amount < low.amount ? variation : low));
    const isFrom = left.some((variation) => variation.amount !== lowest.amount);
    if (prices.length < 2) return;
    prices.forEach((element) => {
      element.hidden = (element.dataset.silvershopProductPrice === 'from') !== isFrom;
      element.querySelector('.silvershop-ui-price__value').textContent = lowest.price;
    });
  };

  const showOldPrice = (price) => {
    if (!oldPrice) return;
    oldPrice.hidden = !price;
    oldPriceValue(oldPrice).textContent = price;
  };

  const showFacts = (textOf) => {
    facts.forEach((fact) => {
      const text = textOf(fact) || '';
      fact.element.hidden = !text;
      fact.text.textContent = text;
    });
  };

  const showState = (state) => {
    buy.hidden = state !== '';
    form.querySelectorAll('[data-silvershop-product-unavailable]').forEach((element) => {
      element.hidden = element.dataset.silvershopProductUnavailable !== state;
    });
  };

  const update = () => {
    const values = chosen();
    const matches = withValues(values);
    const isComplete = values.every(Boolean);
    markValues(values);
    showPrice(matches);
    showState(isComplete ? stateOf(matches) : '');
    if (code) code.textContent = (isComplete && matches[0]?.code) || productCode;
    showOldPrice(isComplete ? matches[0]?.oldPrice || '' : productOldPrice);
    showFacts(isComplete ? ({ type }) => matches[0]?.facts?.[type] : ({ productText }) => productText);
    return matches;
  };

  form.addEventListener('change', (event) => {
    const choice = event.target.closest('[data-silvershop-product-choice]');
    if (!choice) return;
    const images = new Set(update().map((variation) => variation.image || 0));
    // A colour often has one photo for all its sizes: then it is clear before the size is chosen.
    if (images.size === 1 && !images.has(0)) showPhoto([...images][0] - 1);
    const parts = [
      ...prices.filter((element) => !element.hidden),
      ...form.querySelectorAll('[data-silvershop-product-unavailable]:not([hidden])'),
      ...facts.map(({ element }) => element).filter((element) => !element.hidden),
    ];
    announce(parts.map((element) => element.textContent.replace(/\s+/g, ' ').trim()).join('. '));
  });

  // Back to this page: the browser may have kept the choices.
  window.addEventListener('pageshow', update);
  update();
}

function oldPriceValue(oldPrice) {
  return oldPrice.querySelector('[data-silvershop-product-old-price-value]');
}

function markValue(input, state, labels) {
  if (input instanceof HTMLOptionElement) {
    input.dataset.silvershopProductText ??= input.textContent;
    const text = input.dataset.silvershopProductText;
    input.textContent = state && !text.includes(labels[state]) ? `${text} – ${labels[state]}` : text;
    return;
  }
  const chip = input.parentElement;
  let mark = chip.querySelector('[data-silvershop-product-mark]');
  if (!mark) {
    mark = document.createElement('span');
    mark.className = 'silvershop-ui-hidden-text';
    mark.dataset.silvershopProductMark = '';
    chip.append(mark);
  }
  chip.classList.toggle('silvershop-ui-chip--off', state !== '');
  // "Sold out" is already on a value that is sold out whatever else is chosen.
  const note = chip.querySelector('.silvershop-ui-chip__note');
  mark.textContent = state && note?.textContent !== labels[state] ? `, ${labels[state]}` : '';
}

// ---------------------------------------------------------------------------------------------------------------
// Errors
// ---------------------------------------------------------------------------------------------------------------

/** Where the error of a field goes: at an option it is already there, at other fields it is made. Null: not our markup. */
function errorPlace(input) {
  const choice = input.closest('[data-silvershop-product-choice]');
  if (choice) {
    return {
      described: input.type === 'radio' ? choice : input,
      error: choice.querySelector('[data-silvershop-product-choice-error]'),
    };
  }
  const holder = input.closest('.silvershop-product-field, [data-silvershop-product-buy]');
  if (!holder) return null;
  let error = document.getElementById(`${input.id}_error`);
  if (!error) {
    error = document.createElement('p');
    error.id = `${input.id}_error`;
    error.className = 'silvershop-ui-error silvershop-product-form__error';
    error.hidden = true;
    holder.insertBefore(error, holder.querySelector('.silvershop-ui-hint'));
  }
  // In the language of the page when there is a text for it, else in that of the browser.
  const text = (input.validity.valueMissing && input.dataset.silvershopProductMissing)
    || (input.validity.rangeUnderflow && input.dataset.silvershopProductLow)
    || input.validationMessage;
  return { described: input, error, text };
}

function showError(input, isShown) {
  const place = errorPlace(input);
  if (!place) return false;
  const { described, error, text } = place;
  const ids = (described.getAttribute('aria-describedby') || '').split(' ').filter((id) => id && id !== error.id);
  if (isShown) {
    if (text) error.textContent = text;
    ids.unshift(error.id);
    described.setAttribute('aria-invalid', 'true');
  } else {
    described.removeAttribute('aria-invalid');
  }
  error.hidden = !isShown;
  if (ids.length) described.setAttribute('aria-describedby', ids.join(' '));
  else described.removeAttribute('aria-describedby');
  return true;
}

/** What isn't chosen or filled in is said at the field itself, instead of in a bubble that goes away. */
function setUpErrors(form) {
  let isFocused = false;
  form.addEventListener('invalid', (event) => {
    const isShown = showError(event.target, true);
    // The browser would move the focus from the first field to one it has a message of its own for.
    if (isShown || isFocused) event.preventDefault();
    if (!isShown || isFocused) return;
    isFocused = true;
    event.target.focus();
    window.setTimeout(() => { isFocused = false; });
  }, true);
  form.addEventListener('input', (event) => showError(event.target, false));
}

// ---------------------------------------------------------------------------------------------------------------
// Quantity
// ---------------------------------------------------------------------------------------------------------------

function setUpQuantity(form, announce) {
  const buttons = [...form.querySelectorAll('[data-silvershop-product-step]')];
  const input = form.elements.namedItem('Quantity');
  if (!buttons.length || !input) return;
  const mark = () => {
    buttons.forEach((button) => {
      const isLess = Number(button.dataset.silvershopProductStep) < 0;
      const limit = isLess ? input.min : input.max;
      const isAtLimit = limit !== '' && (isLess ? Number(input.value) <= Number(limit) : Number(input.value) >= Number(limit));
      button.setAttribute('aria-disabled', String(isAtLimit));
    });
  };
  buttons.forEach((button) => {
    button.addEventListener('click', () => {
      if (Number(button.dataset.silvershopProductStep) < 0) input.stepDown();
      else input.stepUp();
      showError(input, false);
      mark();
      announce(input.value);
    });
  });
  input.addEventListener('input', mark);
  window.addEventListener('pageshow', mark);
  mark();
}

// ---------------------------------------------------------------------------------------------------------------

if (product) {
  const showPhoto = setUpPhotos();
  const form = find('form.silvershop-product-form');
  if (form) {
    const status = form.querySelector('[data-silvershop-product-status]');
    let timer = 0;
    // With the arrow keys a customer goes through the choices: only the last one is read out.
    const announce = (text) => {
      window.clearTimeout(timer);
      timer = window.setTimeout(() => { status.textContent = text; }, 400);
    };
    setUpErrors(form);
    setUpQuantity(form, announce);
    if (form.dataset.silvershopProductVariations) setUpChoices(form, announce, showPhoto);
  }
}
