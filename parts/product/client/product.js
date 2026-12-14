/**
 * Product page: the price, photo, code, button and the lines below it (how many are left) follow the chosen size, colour
 * or date, the price of a bundle follows what is chosen in it, plus and minus for the quantity, photos that enlarge and
 * videos that play, saving to the wishlist without losing the choices, and the form for who wants to know when something is
 * back. Without this script the same choices can be made and bought; the server checks them either way.
 *
 * The prices and texts come from the server (data-silvershop-product-variations on the form, or an answer to
 * data-silvershop-product-price-link), none of it is about the visitor.
 *
 * For a site: a product that is put in the page later (a quick view) is set up after the event silvershop:product:added on
 * the document. After saving to the wishlist the block sends silvershop:product:wishlist (detail: id, isSaved).
 */

const textOf = (element) => element.textContent.replace(/\s+/g, ' ').trim();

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

function setUpPhotos(product) {
  const element = product.querySelector('[data-silvershop-product-strip]');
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
  setUpZoom(product, strip);
  mark();

  return strip.show;
}

// ---------------------------------------------------------------------------------------------------------------
// Videos: nothing is loaded from YouTube or Vimeo before a click
// ---------------------------------------------------------------------------------------------------------------

/** The group of cookies a video belongs to, for the modules that ask the visitor for consent. */
const VIDEO_CONSENT = 'marketing';

/**
 * Whether a video may play right after a click on it. On a site that asks for consent the visitor first reads where it comes
 * from, until that group is allowed. A site with another tool for consent decides with this event (preventDefault: ask first).
 */
function mayPlay() {
  if (window.SilverShopConsent) return window.SilverShopConsent.has(VIDEO_CONSENT);
  // xddesigners/silverstripe-cookieconsent keeps the allowed groups in its cookie.
  if (window.CookieConsent) return /(?:^|;\s*)CookieConsent=[^;]*Marketing/.test(document.cookie);
  return document.dispatchEvent(new CustomEvent('silvershop:product:video', { cancelable: true }));
}

/** A video in the enlarged view: its picture with a button, and the video itself after a click on that. */
function videoStage(link, template) {
  const stage = template.content.firstElementChild.cloneNode(true);
  const panel = stage.firstElementChild;
  const always = panel.querySelector('[data-silvershop-product-video-always]');
  const image = link.querySelector('img');
  if (image) {
    const poster = new Image();
    poster.className = 'silvershop-product-video__poster';
    poster.alt = '';
    poster.src = image.currentSrc || image.src;
    stage.prepend(poster);
  }

  // A click beside a photo closes the view; by then the button of the video is gone from the page.
  stage.addEventListener('click', (event) => event.stopPropagation());
  const play = () => {
    if (!panel.isConnected) return;
    const frame = document.createElement('iframe');
    const source = new URL(link.dataset.silvershopProductVideo);
    source.searchParams.set('autoplay', '1');
    frame.className = 'silvershop-product-video__frame';
    frame.title = image ? image.alt : '';
    frame.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
    frame.allowFullscreen = true;
    // YouTube doesn't play on a page it can't see the name of.
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    frame.src = source;
    panel.replaceWith(frame);
    frame.focus();
  };
  const stop = () => stage.querySelector('iframe')?.replaceWith(panel);
  const showChoice = () => { always.hidden = !window.SilverShopConsent || mayPlay(); };

  panel.querySelector('[data-silvershop-product-video-play]').addEventListener('click', play);
  always.addEventListener('click', () => {
    window.SilverShopConsent.save([...window.SilverShopConsent.granted(), VIDEO_CONSENT]);
    play();
  });
  showChoice();
  document.addEventListener('consentchange', showChoice);

  return { stage, play, stop };
}

// ---------------------------------------------------------------------------------------------------------------
// Enlarged view
// ---------------------------------------------------------------------------------------------------------------

function setUpZoom(product, photos) {
  const dialog = product.querySelector('[data-silvershop-product-zoom]');
  const links = [...product.querySelectorAll('[data-silvershop-product-enlarge]')];
  if (!dialog) return;
  const strip = photoStrip(dialog.querySelector('[data-silvershop-product-zoom-strip]'));
  const steps = [...dialog.querySelectorAll('[data-silvershop-product-zoom-step]')];
  const videos = new Map();
  let last = 0;
  // Where a step (button or arrow key) goes while the strip is still sliding there: the photo that counts, also when
  // the view is closed or stepped again before it arrives.
  let target = null;

  const mark = () => {
    if (!dialog.open) return;
    const current = strip.current();
    if (current === target) target = null;
    last = target ?? current;
    // Out of view it doesn't play on.
    videos.forEach((video, index) => { if (index !== last) video.stop(); });
    steps.forEach((button) => {
      const next = last + Number(button.dataset.silvershopProductZoomStep);
      button.setAttribute('aria-disabled', String(next < 0 || next >= links.length));
    });
  };
  const fill = () => {
    strip.element.replaceChildren(...links.map((link, index) => {
      const item = document.createElement('li');
      item.className = 'silvershop-product-zoom__item';
      if (link.dataset.silvershopProductVideo) {
        videos.set(index, videoStage(link, dialog.querySelector('[data-silvershop-product-video-panel]')));
        item.append(videos.get(index).stage);
        return item;
      }
      const image = document.createElement('img');
      image.className = 'silvershop-product-zoom__image';
      image.loading = 'lazy';
      image.alt = link.querySelector('img').alt;
      image.src = link.href;
      item.append(image);
      return item;
    }));
  };
  const step = (direction) => {
    target = Math.max(0, Math.min((target ?? strip.current()) + direction, links.length - 1));
    strip.show(target);
    mark();
  };
  // The visitor swipes or scrolls: the strip itself says where it is again.
  const release = () => {
    target = null;
    mark();
  };

  links.forEach((link, index) => {
    link.addEventListener('click', (event) => {
      if (isNewTab(event)) return;
      event.preventDefault();
      if (!strip.element.children.length) fill();
      dialog.showModal();
      dialog.querySelector('[data-silvershop-product-zoom-close]').focus();
      target = null;
      strip.show(index, 'instant');
      mark();
      // The click was on the video, which says where it comes from.
      if (mayPlay()) videos.get(index)?.play();
    });
  });
  strip.element.addEventListener('scroll', mark, { passive: true });
  strip.element.addEventListener('scrollend', release);
  ['pointerdown', 'wheel'].forEach((type) => strip.element.addEventListener(type, release, { passive: true }));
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
  // Back on the page at the photo that was last in view (or being slid to); a closed dialog has no size to measure.
  dialog.addEventListener('close', () => {
    target = null;
    videos.forEach((video) => video.stop());
    photos.show(last, 'instant');
    links[last].focus({ preventScroll: true });
  });
}

function isNewTab(event) {
  return event.metaKey || event.ctrlKey || event.shiftKey;
}

// ---------------------------------------------------------------------------------------------------------------
// Price
// ---------------------------------------------------------------------------------------------------------------

/** The price on the page: "From" and the exact one, or only that when nothing that has to be chosen changes it. */
function priceTag(product) {
  const prices = [...product.querySelectorAll('[data-silvershop-product-price]')];
  return {
    show: (price, isFrom) => prices.forEach((element) => {
      if (prices.length > 1) element.hidden = (element.dataset.silvershopProductPrice === 'from') !== isFrom;
      element.querySelector('.silvershop-ui-price__value').textContent = price;
    }),
    shown: () => prices.filter((element) => !element.hidden),
    hasRange: prices.length > 1,
  };
}

/** A bundle: the server adds up what is chosen, as it does in the cart. */
function setUpBundle(product, form, announce) {
  const tag = priceTag(product);
  const separately = product.querySelector('[data-silvershop-product-separately]');
  const [first] = tag.shown();
  if (!first) return;
  const onOpening = {
    price: first.querySelector('.silvershop-ui-price__value').textContent.trim(),
    isFrom: tag.hasRange,
    separately: separately ? separately.textContent : '',
  };
  let last = '';
  let request = null;

  const show = (answer) => {
    tag.show(answer.price, answer.isFrom);
    if (!separately) return;
    separately.textContent = answer.separately;
    separately.hidden = !answer.separately;
  };
  const update = async (isAnnounced) => {
    const url = new URL(form.dataset.silvershopProductPriceLink, document.baseURI);
    form.querySelectorAll('[data-silvershop-product-options] input:checked').forEach((input) => {
      url.searchParams.append(input.name, input.value);
    });
    if (url.search === last) return;
    last = url.search;
    request?.abort();
    request = new AbortController();
    const { signal } = request;
    first.parentElement.setAttribute('aria-busy', 'true');
    let answer = onOpening;
    try {
      const response = url.search ? await fetch(url, { signal, headers: { Accept: 'application/json' } }) : null;
      if (response?.ok) answer = await response.json();
      else if (response) last = '';
    } catch (error) { last = signal.aborted ? last : ''; }
    // A newer choice has its own answer. Without one the page says what it said without the script.
    if (signal.aborted) return;
    first.parentElement.removeAttribute('aria-busy');
    show(answer);
    if (!isAnnounced) return;
    const parts = [...tag.shown(), ...(separately && !separately.hidden ? [separately] : [])];
    announce(parts.map(textOf).join('. '));
  };

  form.addEventListener('change', (event) => {
    if (event.target.closest('[data-silvershop-product-options]')) update(true);
  });
  // Back to this page, or the page again after an error: the choices are still there.
  window.addEventListener('pageshow', () => update(false));
}

// ---------------------------------------------------------------------------------------------------------------
// Choices
// ---------------------------------------------------------------------------------------------------------------

function setUpChoices(product, form, announce, showPhoto, alert) {
  const { variations, labels } = JSON.parse(form.dataset.silvershopProductVariations);
  const choices = [...form.querySelectorAll('[data-silvershop-product-choice]')];
  const buy = form.querySelector('[data-silvershop-product-buy]');
  const tag = priceTag(product);
  const code = product.querySelector('[data-silvershop-product-code]');
  const productCode = code ? code.textContent : '';
  const oldPrice = product.querySelector('[data-silvershop-product-old-price]');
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
    if (tag.hasRange) tag.show(lowest.price, left.some((variation) => variation.amount !== lowest.amount));
  };

  const showOldPrice = (price) => {
    if (!oldPrice) return;
    oldPrice.hidden = !price;
    oldPriceValue(oldPrice).textContent = price;
  };

  const showFacts = (factText) => {
    facts.forEach((fact) => {
      const text = factText(fact) || '';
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
    alert.follow(isComplete, (isComplete && matches[0]?.id) || 0);
    return matches;
  };

  form.addEventListener('change', (event) => {
    const choice = event.target.closest('[data-silvershop-product-choice]');
    if (!choice) return;
    const images = new Set(update().map((variation) => variation.image || 0));
    // A colour often has one photo for all its sizes: then it is clear before the size is chosen.
    if (images.size === 1 && !images.has(0)) showPhoto([...images][0] - 1);
    const parts = [
      ...tag.shown(),
      ...form.querySelectorAll('[data-silvershop-product-unavailable]:not([hidden])'),
      ...facts.map(({ element }) => element).filter((element) => !element.hidden),
    ];
    announce(parts.map(textOf).join('. '));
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
  const choice = input.closest('[data-silvershop-product-choice], [data-silvershop-product-options]');
  if (choice) {
    return {
      described: input instanceof HTMLSelectElement ? input : choice,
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
    || (input.validity.rangeOverflow && input.dataset.silvershopProductHigh)
    || (input.validity.typeMismatch && input.dataset.silvershopProductMissing)
    || input.validationMessage;
  return { described: input, error, text };
}

function showError(input, isShown, message = '') {
  const place = errorPlace(input);
  if (!place) return false;
  const { described, error } = place;
  const text = message || place.text;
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

/** A group to choose some from (the contents of a bundle): how many is checked like a field that is empty. */
function setUpGroups(form) {
  form.querySelectorAll('[data-silvershop-product-options]').forEach((group) => {
    const boxes = [...group.querySelectorAll('input[type="checkbox"]:not(:disabled)')];
    const minimum = Number(group.dataset.silvershopProductMinimum) || 0;
    const maximum = Number(group.dataset.silvershopProductMaximum) || Infinity;
    if (!boxes.length) return;
    const check = () => {
      const count = boxes.filter((box) => box.checked).length;
      const isWrong = count < minimum || count > maximum;
      boxes[0].setCustomValidity(isWrong ? group.querySelector('[data-silvershop-product-choice-error]').textContent : '');
      // One too many is said at once, one too few when the customer is done.
      if (count > maximum) showError(boxes[0], true);
    };
    group.addEventListener('change', check);
    window.addEventListener('pageshow', check);
    check();
  });
}

// ---------------------------------------------------------------------------------------------------------------
// Quantity
// ---------------------------------------------------------------------------------------------------------------

/** A whole number: the browser knows its limits. */
function wholeNumber(input) {
  return {
    isAtLimit: (direction) => {
      const limit = direction < 0 ? input.min : input.max;
      if (limit === '') return false;
      return direction < 0 ? Number(input.value) <= Number(limit) : Number(input.value) >= Number(limit);
    },
    step: (direction) => (direction < 0 ? input.stepDown() : input.stepUp()),
    check: () => {},
  };
}

/** Metres or kilos: "1,5" and "1.5" are the same, whatever the language of the browser. The server has the same rules. */
function measure(input) {
  const { step, minimum, maximum, decimals, mark, texts } = JSON.parse(input.dataset.silvershopProductMeasure);
  const highest = maximum === null ? Infinity : Math.floor(maximum / step + 0.001) * step;
  const read = () => {
    const text = input.value.replace(/\s/g, '').replaceAll(',', '.');
    const isNumber = /^(\d+\.?\d*|\.\d+)$/.test(text) && (text.split('.')[1] || '').length <= decimals;
    return isNumber ? Number(text) : NaN;
  };
  const error = () => {
    const amount = read();
    if (input.value.trim() === '') return '';
    if (Number.isNaN(amount)) return texts.wrong;
    if (amount < minimum) return texts.low;
    if (maximum !== null && amount > maximum) return texts.high;
    return Math.abs(amount / step - Math.round(amount / step)) > 0.001 ? texts.step : '';
  };
  const check = () => input.setCustomValidity(error());
  return {
    isAtLimit: (direction) => (direction < 0 ? read() <= minimum : read() >= highest),
    step: (direction) => {
      const steps = (read() || 0) / step;
      // From something in between to the next step.
      const next = direction < 0 ? Math.ceil(steps - 0.001) - 1 : Math.floor(steps + 0.001) + 1;
      const amount = Math.min(highest, Math.max(minimum, next * step));
      input.value = String(Number(amount.toFixed(4))).replace('.', mark);
      check();
    },
    check,
  };
}

function setUpQuantity(form, announce) {
  const buttons = [...form.querySelectorAll('[data-silvershop-product-step]')];
  const input = form.elements.namedItem('Quantity');
  if (!buttons.length || !input) return;
  const amount = input.dataset.silvershopProductMeasure ? measure(input) : wholeNumber(input);
  const mark = () => {
    amount.check();
    buttons.forEach((button) => {
      button.setAttribute('aria-disabled', String(amount.isAtLimit(Number(button.dataset.silvershopProductStep))));
    });
  };
  buttons.forEach((button) => {
    button.addEventListener('click', () => {
      const direction = Number(button.dataset.silvershopProductStep);
      if (!amount.isAtLimit(direction)) amount.step(direction);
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
// Other forms on the page: the choices stay
// ---------------------------------------------------------------------------------------------------------------

const KEPT = 'silvershop-product-choices';
const KEPT_MINUTES = 10;

/** A form that loads this page again (a review, a question) would empty the product form: it is filled in again then. */
function keepChoices(form) {
  const isBox = (field) => field.type === 'checkbox' || field.type === 'radio';
  const fields = form ? [...form.elements].filter((field) => (
    field.name && !field.disabled && !['hidden', 'submit', 'button', 'file', 'password'].includes(field.type)
  )) : [];
  const keyOf = (field) => JSON.stringify([field.name, isBox(field) ? field.value : '']);

  const keep = () => {
    const values = fields.map((field) => [keyOf(field), isBox(field) ? field.checked : field.value]);
    try {
      window.sessionStorage.setItem(KEPT, JSON.stringify({ page: window.location.pathname, time: Date.now(), values }));
    } catch (error) { /* Storage is off: the page opens without choices, as without the script. */ }
  };
  try {
    const { page, time, values } = JSON.parse(window.sessionStorage.getItem(KEPT)) || {};
    window.sessionStorage.removeItem(KEPT);
    if (page === window.location.pathname && Date.now() - time < KEPT_MINUTES * 60000) {
      const kept = new Map(values);
      fields.filter((field) => kept.has(keyOf(field))).forEach((field) => {
        field[isBox(field) ? 'checked' : 'value'] = kept.get(keyOf(field));
      });
    }
  } catch (error) { /* As above. */ }

  // On the window: by then a script that sends its form itself has said so.
  window.addEventListener('submit', (event) => {
    if (!event.defaultPrevented && event.target !== form && event.target.method === 'post') keep();
  });
  return keep;
}

/**
 * The heart of silvershop-suite/wishlist: its form is sent in the background, and the button of the page that comes back takes
 * the place of this one. The module's own script for more than one list does its own work.
 */
function setUpWishlist(product, keep) {
  const WISHLIST = '[data-silvershop-product-wishlist]';
  const block = product.querySelector(WISHLIST);
  if (!block) return;
  const status = product.querySelector('[data-silvershop-product-wishlist-status]');
  let isSending = false;

  const post = (form) => {
    const body = new FormData(form);
    // The module goes back to the page it was sent from: for a product in another page, that page doesn't have the button.
    if (product.dataset.silvershopProductLink) body.set('BackURL', product.dataset.silvershopProductLink);
    return fetch(form.action, { method: 'POST', body, credentials: 'same-origin' });
  };
  const send = async (form) => {
    const response = await post(form);
    if (response.ok) return response;
    const token = await ownToken();
    const input = token && form.elements.namedItem(token.name);
    if (!input || input.value === token.value) return response;
    input.value = token.value;
    return post(form);
  };

  block.addEventListener('submit', async (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.closest('[data-wishlist-multi]')) return;
    event.preventDefault();
    if (isSending) return;
    isSending = true;
    let response = null;
    let answer = null;
    try {
      response = await send(form);
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      answer = response.ok ? page.querySelector(WISHLIST) : null;
    } catch (error) { answer = null; }
    isSending = false;
    const button = answer?.querySelector('button');
    if (button) {
      const isSaved = button.classList.contains('is-saved');
      block.replaceChildren(...answer.childNodes);
      button.focus({ preventScroll: true });
      status.textContent = isSaved ? status.dataset.saved : status.dataset.removed;
      // For the site, like a count in its header.
      const id = Number(form.elements.namedItem('ProductID')?.value) || 0;
      block.dispatchEvent(new CustomEvent('silvershop:product:wishlist', { bubbles: true, detail: { id, isSaved } }));
      return;
    }
    keep();
    // Another page, like the one to log in. Sending it again could undo what was just done.
    if (response?.redirected) window.location.assign(response.url);
    else form.submit();
  });
}

// ---------------------------------------------------------------------------------------------------------------
// Back in stock
// ---------------------------------------------------------------------------------------------------------------

/** A cached page holds the security token of someone else. The cart part, when it is on, knows this visitor's. */
async function ownToken() {
  const settings = document.getElementById('silvershop-cart-settings');
  if (!settings) return null;
  const response = await fetch(JSON.parse(settings.textContent).fragments, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Silvershop-Cart': 'token' },
  });
  return (await response.json()).token;
}

/** Sends the form; the answer is a list of errors, a message, or null when only the page itself has it. */
async function sendAlert(form, submitter) {
  const response = await fetch(form.action, {
    method: 'POST',
    body: new FormData(form, submitter),
    credentials: 'same-origin',
    redirect: 'manual',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
  });
  return response.ok ? response.json() : null;
}

/** The form for who wants to know when a product, size or date is back: for the chosen one when that is sold out. */
function setUpAlert(product, keep) {
  const form = product.querySelector('[data-silvershop-product-alert]');
  if (!form) return { follow: () => {} };
  const fields = form.querySelector('[data-silvershop-product-alert-fields]');
  const which = form.querySelector('[data-silvershop-product-alert-which]');
  const isWaiting = form.dataset.silvershopProductAlert === 'waiting';
  form.hidden = isWaiting;
  form.dataset.silvershopProductAlert = '';
  let variation = 0;
  let isSending = false;
  setUpErrors(form);

  const say = (text, type) => {
    form.querySelector('.silvershop-ui-message')?.remove();
    if (!text) return;
    const message = document.createElement('p');
    message.className = `silvershop-ui-message${type === 'good' ? ' silvershop-ui-message--good' : ''}`;
    message.textContent = text;
    message.tabIndex = -1;
    fields.before(message);
    // The button that had the focus is gone.
    message.focus();
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    // Some sites turn the browser's own check off.
    if (isSending || !form.checkValidity()) return;
    isSending = true;
    let answer = null;
    try {
      answer = await sendAlert(form, event.submitter);
      const token = answer ? null : await ownToken();
      const input = token && form.elements.namedItem(token.name);
      if (input && input.value !== token.value) {
        input.value = token.value;
        answer = await sendAlert(form, event.submitter);
      }
    } catch (error) { answer = null; }
    isSending = false;
    if (Array.isArray(answer)) {
      const inputs = answer.map(({ fieldName, message }) => {
        const input = form.elements.namedItem(fieldName) || form.elements.namedItem('Email');
        showError(input, true, message);
        return input;
      });
      inputs[0]?.focus();
    } else if (answer) {
      fields.hidden = true;
      say(answer.message, answer.type);
    } else {
      // Without the script: the page comes back with the answer.
      keep();
      form.submit();
    }
  });

  return {
    follow: (isComplete, id) => {
      // After sending without the script the page opens with nothing but the answer: that stays until the next choice.
      form.hidden = id ? !fields : isComplete || isWaiting;
      if (!id || !fields) return;
      which.hidden = true;
      which.querySelector('select').value = String(id);
      if (id !== variation) {
        fields.hidden = false;
        say('');
      }
      variation = id;
    },
  };
}

// ---------------------------------------------------------------------------------------------------------------

/** To the reviews on this page, whatever is behind the address in the bar. */
function setUpJumps(product) {
  product.querySelectorAll('[data-silvershop-product-jump]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (isNewTab(event) || !document.getElementById(link.dataset.silvershopProductJump)) return;
      event.preventDefault();
      window.location.hash = link.dataset.silvershopProductJump;
    });
  });
}

/** After sending a review the page opens at that form, with the answer. The module folds the form away again: unfold it. */
function showSentForm(product) {
  const form = window.location.hash && document.getElementById(window.location.hash.slice(1));
  const folded = form && product.contains(form) && form.closest('[hidden]');
  if (!folded) return;
  folded.hidden = false;
  const button = folded.parentElement.querySelector('[data-review-toggle]');
  if (button) button.hidden = true;
  form.scrollIntoView();
}

/**
 * One product: the one of the page, or one that a site shows in another page later, like in a quick view. That one has
 * data-silvershop-product="preview" and the address of its own page in data-silvershop-product-link: what only the page
 * of the product does (filling in the choices again, going to the reviews) is left out.
 */
function setUpProduct(product) {
  const form = product.querySelector('form.silvershop-product-form');
  const isPreview = product.dataset.silvershopProduct === 'preview';
  // First: what follows looks at what is chosen.
  const keep = isPreview ? () => {} : keepChoices(form);
  const showPhoto = setUpPhotos(product);
  const alert = setUpAlert(product, keep);
  setUpWishlist(product, keep);
  if (!isPreview) {
    setUpJumps(product);
    showSentForm(product);
  }
  if (form) {
    const status = form.querySelector('[data-silvershop-product-status]');
    let timer = 0;
    // With the arrow keys a customer goes through the choices: only the last one is read out.
    const announce = (text) => {
      window.clearTimeout(timer);
      timer = window.setTimeout(() => { status.textContent = text; }, 400);
    };
    setUpErrors(form);
    setUpGroups(form);
    setUpQuantity(form, announce);
    if (form.dataset.silvershopProductVariations) setUpChoices(product, form, announce, showPhoto, alert);
    if (form.dataset.silvershopProductPriceLink) setUpBundle(product, form, announce);
  }
}

/** Each product once. A site that puts one in the page later sends silvershop:product:added after that. */
function setUpAll() {
  document.querySelectorAll('[data-silvershop-product]').forEach((product) => {
    if ('silvershopProductReady' in product.dataset) return;
    product.dataset.silvershopProductReady = '';
    setUpProduct(product);
  });
}

setUpAll();
document.addEventListener('silvershop:product:added', setUpAll);
