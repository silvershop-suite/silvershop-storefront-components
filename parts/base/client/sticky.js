/**
 * Keeps what sticks to the top of the window (the order summary) below the site's own sticky header, whatever its
 * markup: measures a bar that is fixed or stuck to the top and hands its height to the CSS as
 * --silvershop-sticky-header. A site can set --silvershop-sticky-top itself instead; that wins. Without this script the
 * summary sticks to the top of the window.
 */

const root = document.documentElement;
let watched = null;
let queued = false;

// The bar over the middle of the top edge, if it sticks there. Not a dialog or a small button, so wide and not tall.
function stickyHeader() {
  return document.elementsFromPoint(window.innerWidth / 2, 1).find((element) => {
    const { position } = getComputedStyle(element);
    if (position !== 'fixed' && position !== 'sticky') return false;
    // Not what the shop itself puts there.
    if (element.closest('.silvershop-ui')) return false;
    const box = element.getBoundingClientRect();
    return box.width >= window.innerWidth / 2 && box.height <= window.innerHeight * 0.4;
  });
}

function measure() {
  queued = false;
  const header = stickyHeader();
  const height = header ? Math.max(0, Math.round(header.getBoundingClientRect().bottom)) : 0;
  root.style.setProperty('--silvershop-sticky-header', `${height}px`);
  // Headers often shrink with a transition after scrolling.
  if (header && header !== watched) {
    if (watched) sizes.unobserve(watched);
    watched = header;
    sizes.observe(header);
  }
}

function queue() {
  if (queued) return;
  queued = true;
  requestAnimationFrame(measure);
}

const sizes = new ResizeObserver(queue);
window.addEventListener('scroll', queue, { passive: true });
window.addEventListener('resize', queue);
queue();
