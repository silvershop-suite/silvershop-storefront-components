/**
 * The page while a payment is being confirmed: asks the server every few seconds whether it came through and opens the
 * result. After a few minutes it stops and says so. Without this script the page refreshes itself.
 *
 * The addresses and texts are on the element, in the data attributes of silvershop-suite/order-confirmation.
 */

const EVERY = 6000;
const TRIES = 40;

const box = document.querySelector('[data-silvershop-confirmation] [data-oc-poll]');
let tries = 0;
let timer = 0;

function open(address) {
  // Not a step in the history: back goes to the page before the payment, not to "waiting".
  if (address) window.location.replace(address);
}

function stop() {
  const text = box.querySelector('[data-oc-status-text]') || box;
  box.classList.add('silvershop-confirmation-waiting--done');
  if (box.dataset.ocTimeoutText) text.textContent = box.dataset.ocTimeoutText;
}

function later() {
  window.clearTimeout(timer);
  timer = window.setTimeout(check, EVERY);
}

async function check() {
  // In another tab (the bank's, for example): go on when the customer is back.
  if (document.hidden) return;
  tries += 1;
  try {
    const response = await fetch(box.dataset.ocPoll, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    const data = response.ok ? await response.json() : {};
    if (data.paid || data.state === 'success') {
      open(data.redirect || box.dataset.ocSuccess);
      return;
    }
    if (data.state === 'failed' || data.state === 'cancelled') {
      open(box.dataset.ocFailed);
      return;
    }
  } catch (error) {
    // Offline for a moment: the next time.
  }
  if (tries >= TRIES) stop();
  else later();
}

if (box) {
  later();
  document.addEventListener('visibilitychange', () => {
    if (document.hidden || tries >= TRIES) return;
    window.clearTimeout(timer);
    check();
  });
}
