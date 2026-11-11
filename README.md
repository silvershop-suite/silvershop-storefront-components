# SilverShop Storefront Components

The **shell-less, framework-neutral component layer** for the SilverShop suite's storefront. It owns the
baseline styling for the shop pages (PLP, PDP, product card, price, cart, checkout, account, compare, …)
as a single stylesheet that reads **design tokens** (CSS custom properties) only, no Bootstrap, no site
shell.

This is the shared base under all three storefront tiers (see `journal/PLAN-storefront-split.md`):

- **`silvershop-suite/storefront`** (premium theme) compiles this component layer into its own
  `theme.css`, together with Bootstrap, the 5 skins and the whole-site shell.
- **storefront-basic / storefront-lite** (and headless) install *this* package and load its standalone
  `components.css`, which is how they get a **styled checkout without the premium shell**.

## What it ships

- `client/src/scss/` — the framework-neutral component Sass (`_components`, `_overrides`, `_compare`,
  `_watch-price`, `_post-payment`, `_product-gallery-video`) plus `_tokens-default` (the Neutral token
  values on `:root`, so components render styled with no theme present).
- `client/dist/components.css` — the compiled baseline (built from `components-standalone.scss`).
- `ComponentsRequirements` — a `ContentController` extension that injects `components.css` on the
  frontend, **unless `inject_components_css` is turned off** (the premium theme does this, because its
  `theme.css` already carries the layer, so the baseline is never loaded twice).

## Build

```bash
npm install
npm run build     # client/src/scss/components-standalone.scss → client/dist/components.css
npm run watch
```

The component Sass uses no Sass features beyond `@import` + `@media` (it is plain CSS reading tokens), so
the premium theme sources these same partials via a relative `@import` and its `theme.css` build stays
byte-for-byte identical, the extraction changes ownership, not output.

## Requirements

SilverStripe CMS 6, SilverShop core ^6, PHP 8.2+.
