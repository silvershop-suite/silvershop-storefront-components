/**
 * Sign-in pages: two tabs on a small screen (sign in, create account), a button that shows the password, how strong a new
 * password is, and the focus on what went wrong. Without this script every form works the same.
 */

const root = document.querySelector('[data-silvershop-signin]');

function initTabs(tablist) {
  const tabs = [...tablist.querySelectorAll('[role="tab"]')];
  const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));
  const titles = panels.map((panel) => panel.getAttribute('aria-labelledby'));
  // After a failed "create account" that panel, else the one in the address (#register), else signing in.
  const invalid = panels.findIndex((panel) => panel.querySelector('form [aria-invalid="true"], form [data-silvershop-signin-message]'));
  const asked = panels.findIndex((panel) => `#${panel.id}` === window.location.hash);
  let active = Math.max(invalid >= 0 ? invalid : asked, 0);
  let isTabs = null;

  function show() {
    tabs.forEach((tab, index) => {
      tab.setAttribute('aria-selected', String(index === active));
      tab.tabIndex = index === active ? 0 : -1;
    });
    panels.forEach((panel, index) => {
      panel.hidden = isTabs && index !== active;
      panel.setAttribute('aria-labelledby', isTabs ? tabs[index].id : titles[index]);
      if (isTabs) panel.setAttribute('role', 'tabpanel');
      else panel.removeAttribute('role');
    });
  }

  function open(index, isFocused = false) {
    active = index;
    show();
    if (isFocused) tabs[index].focus();
  }

  tabs.forEach((tab, index) => tab.addEventListener('click', () => open(index)));
  tablist.addEventListener('keydown', (event) => {
    const last = tabs.length - 1;
    const next = {
      ArrowRight: active === last ? 0 : active + 1,
      ArrowLeft: active === 0 ? last : active - 1,
      Home: 0,
      End: last,
    }[event.key];
    if (next === undefined) return;
    event.preventDefault();
    open(next, true);
  });
  window.addEventListener('hashchange', () => {
    const index = panels.findIndex((panel) => `#${panel.id}` === window.location.hash);
    if (index >= 0) open(index);
  });

  // The stylesheet decides at which width the tabs are there.
  tablist.hidden = false;
  const measure = () => {
    const now = window.getComputedStyle(tablist).display !== 'none';
    if (now === isTabs) return;
    isTabs = now;
    show();
  };
  measure();
  new ResizeObserver(measure).observe(root);
}

function initToggle(button) {
  const input = document.getElementById(button.getAttribute('aria-controls'));
  button.hidden = false;
  button.addEventListener('click', () => {
    const isShown = input.type === 'password';
    input.type = isShown ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(isShown));
  });
}

// A hint while typing; the server decides what is strong enough.
function initStrength(field) {
  const input = field.querySelector('input');
  const meter = field.querySelector('[data-silvershop-signin-score]');
  const label = meter.querySelector('[data-silvershop-signin-words]');
  const words = [label.textContent, ...label.dataset.silvershopSigninWords.split('|')];
  const rules = {
    length: (value) => value.length >= 8,
    mix: (value) => /\p{L}/u.test(value) && /\d/.test(value),
    case: (value) => /\p{Lu}/u.test(value) || /[^\p{L}\d\s]/u.test(value),
  };

  function score(value) {
    if (!value) return 0;
    if (!rules.length(value)) return 1;
    return 1 + Number(rules.mix(value)) + Number(rules.case(value)) + Number(value.length >= 14);
  }

  input.addEventListener('input', () => {
    const points = score(input.value);
    meter.dataset.silvershopSigninScore = String(points);
    if (label.textContent !== words[points]) label.textContent = words[points];
    field.querySelectorAll('[data-silvershop-signin-rule]').forEach((rule) => {
      rule.toggleAttribute('data-silvershop-signin-met', rules[rule.dataset.silvershopSigninRule](input.value));
    });
  });
}

if (root) {
  const tablist = root.querySelector('[data-silvershop-signin-tabs]');
  if (tablist) initTabs(tablist);
  root.querySelectorAll('[data-silvershop-signin-toggle]').forEach(initToggle);
  root.querySelectorAll('[data-silvershop-signin-strength]').forEach(initStrength);
  const wrong = root.querySelector('[data-silvershop-signin-message], form [aria-invalid="true"]');
  if (wrong) {
    // The address has the form's anchor then: going there, after the page has loaded, takes the focus away again.
    if (document.readyState === 'complete') wrong.focus();
    else window.addEventListener('load', () => window.setTimeout(() => wrong.focus(), 0), { once: true });
  }
}
