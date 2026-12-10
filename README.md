# SilverShop Storefront Components

Shop-page templates and one stylesheet for [SilverShop](https://github.com/silvershop/silvershop-core) on
Silverstripe CMS 6. Install it on any Silverstripe site and the shop pages (product list, product page, cart, checkout,
order confirmation, account) are laid out and styled inside the site's own header and footer. There is no site shell
and no Bootstrap: the templates use plain HTML and the stylesheet reads design tokens (CSS custom properties), so a site
restyles everything by setting a handful of variables.

The silvershop-suite/storefront theme builds on this package and adds the whole-site shell, skins and scripts.

## What it ships

- **Templates** for the shop pages, replacing core's:
  - product list (`ProductCategory`) with header, toolbar, facets, active filters and pagination;
  - product page (`Product`) with gallery, buy box, sticky buy bar, long content, food information, bundle contents,
    upsells, reviews and related products;
  - product card, price tag, rating, breadcrumb and icon sprite;
  - checkout (single page) and the order confirmation, failed and order pages (the cart and a stepped checkout are parts,
    see [Parts](#parts));
  - account: dashboard, order history and order, address book, profile, wishlist, alerts;
  - register, brands, search and product comparison pages.
- **`client/dist/components.css`**: the compiled stylesheet, loaded on every frontend page. Sources in
  `client/src/scss/`, with the default token values in `_tokens-default.scss`.
- **`$ModuleExists('vendor/module')`**: a template global used to show an optional module's part only when that
  module is installed.

## Installation

```bash
composer require silvershop-suite/storefront-components
```

Then list the package as a theme set, so its templates replace core's (your own theme first, `$default` last):

```yaml
SilverStripe\View\SSViewer:
  themes:
    - '$public'
    - 'mytheme'
    - 'silvershop-suite/storefront-components'
    - '$default'
```

Run `dev/build?flush=all`. Without the theme entry, core's templates stay in charge and only the stylesheet loads.

## Parts

The shop pages move one by one into self-contained parts (`parts/`). A part changes nothing until a site turns it on,
fits inside any site and can be turned on on its own.

### Cart

Cart page, side cart and header link, on core's own cart form.

Turn it on with one theme entry, after your own templates (list `/app` first when they live in `app/templates`):

```yaml
SilverStripe\View\SSViewer:
  themes:
    - '$public'
    - '/app'
    - 'mytheme'
    - 'silvershop-suite/storefront-components:/parts/cart'
    - '$default'
```

Put the cart icon in your header with `<% include SilverShop/Storefront/Cart/CartLink %>`. Nothing else is needed: the
side cart is fetched when it opens, so it isn't part of your (cacheable) pages. Without JavaScript everything works with
full page loads.

| Setting on `SilverShop\StorefrontComponents\Cart\CartPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / script |
| `side_cart` | `true` | Open the side cart after adding a product and from the header link |
| `show_variation_field` | `false` | Switch to another variation in the cart |
| `show_comment_field` | `false` | A comment per line |
| `shipping_modifiers` | silvershop/shipping's | Order lines that read "Calculated later" until a shipping method is chosen |
| `tax_note` | `''` | `'included'` or `'excluded'`: text under the total |

Templates live in `parts/cart/templates/SilverShop/Storefront/Cart/`; copy the one you want to change to the same path in
your own templates. `CartSummaryExtra.ss` is empty and meant for your own lines under the checkout button. Discount codes
come from silvershop/discounts (its own coupon form).

Colours follow Bootstrap 5's variables when the site has them. To set your own:

```css
:root { --silvershop-accent: #8a1538; --silvershop-radius: 0; --silvershop-page-width: 1320px; }
.silvershop-ui { --silvershop-unit: 1em; } /* every size follows this; default: the text size around the shop */
```

The shop pages take the width of the site's own container, so they line up with the header: the class `container`
(Bootstrap, Tailwind), or the one your site uses. Without one they use `--silvershop-page-width`.

```yaml
SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals:
  container_class: 'container-xl'
```

On the cart page and in the checkout the order summary stays in view while scrolling, below the site's own sticky header:
a small script measures that. To set the distance yourself: `:root { --silvershop-sticky-top: 6rem; }`.

Your own markup can use the script too:

| Attribute | On | Does |
|---|---|---|
| `data-silvershop-cart-open` | a link to the cart page | Opens the side cart |
| `data-silvershop-cart-count` | any element | Shows the number of items; on a cached page the script corrects it |
| `data-silvershop-cart-add="Product title"` | a form that posts to a product's `$addLink` | Adds without leaving the page |

After a change the document gets a `silvershop:cart:updated` event with the new state in `event.detail` (`added` holds the
title of a product that was just added).

### Checkout

Checkout page with progress, order summary and "Check your order", on core's own checkout. Stepped or one page is
core's choice (`SilverShop\Page\CheckoutPage.steps`); both use the same pieces. Turn it on with a theme entry, like the
cart: `'silvershop-suite/storefront-components:/parts/checkout'`.

- Steps are grouped in the progress bar (contact, address, delivery, payment). A step only counts as done when core has
  its details; opening a later step directly goes to the first unfinished one.
- "Check your order" on the last step: contact (and VAT number), addresses in the country's layout with the company
  name, delivery with the chosen date and time, gift options, payment method. Each row links back to its step.
- On one page the form is split into sections, and "billing address same as delivery" is handled on the server.
- The button that places the order says "Order and pay". When the order changed after it was shown (an item no longer
  for sale, another price), it is not placed and nothing is charged: the customer sees the order again with a notice.
  The same form sent twice (a double click, the back button) shows the order that was just placed.
- A notice after a payment that didn't finish.
- Shipping and payment methods are cards; the delivery date picker of silvershop-suite/delivery-scheduling is chips.
- On one page with silvershop/shipping (core's one-page form has no shipping method choice) the methods are cards in
  the delivery section, priced for the address as the form shows it: the order's address, or the shop's only country.
  Without a country yet every method is shown, and those that need the address say so; a pickup needs none. The
  method sent is checked against the address sent with it: one that address can't get is refused on its field, with
  the options for that address. The address and method are saved on the order before it is placed, so the summary
  shows the shipping line; when that changes the total the customer saw, the order is refused once so they can check
  the new total. A single method is chosen right away.
- Everything works without JavaScript; the script hides the billing address when it's the same, prevents a double
  submit and moves the focus to the first error. On one page it updates the delivery options and the order summary
  as soon as the delivery address or the method changes.

| Setting on `SilverShop\StorefrontComponents\Checkout\CheckoutPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / script |
| `step_groups` | contact, address, delivery, payment | Core's steps grouped for the progress bar |
| `option_cards` | `ShippingMethodID`, `PaymentMethod` | Option lists shown as cards |
| `option_chips` | `DeliveryScheduleSlot` | Option lists with many short choices shown as chips |
| `repeat_window` | `1800` | Seconds in which the same order form sent again shows the placed order |

Templates live in `parts/checkout/templates/SilverShop/Storefront/Checkout/`. `CheckoutSummaryExtra.ss` is empty and
meant for your own lines under the order summary.

### After ordering

The pages of silvershop-suite/order-confirmation in the same look as the checkout: thank you, payment being confirmed,
payment failed or cancelled, already paid. Needs that module; turn it on with a theme entry, like the cart:
`'silvershop-suite/storefront-components:/parts/confirmation'`.

- First what happened and the order number, then what happens next, the order with its totals, and the details: delivery
  with the chosen date and time, addresses, payment, contact and VAT number, gift, notes. The text of the checkout page
  (`PurchaseComplete`) is shown on the thank-you page.
- It only says what is true for the order. The confirmation email is mentioned when the shop sends one: core's
  `SilverShop\Checkout\OrderProcessor.send_confirmation` (off by default) or the receipt of a paid order. "What happens
  next" uses the chosen delivery or pick-up time and leaves out what isn't known; a shipping method without a time shows
  its own description.
- The payment in words: "Paid", "Still to pay: €21.94". A payment that failed can be tried again on the same page with the
  payment methods of the checkout. Without an online method the page says to contact the shop.
- While a payment is being confirmed the page checks every few seconds and opens the result; without JavaScript it
  refreshes itself.
- Prints as a compact overview without buttons.

| Setting on `SilverShop\StorefrontComponents\Confirmation\ConfirmationPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / script |
| `refresh` | `15` | Seconds between two refreshes without script |

Templates live in `parts/confirmation/templates/SilverShop/Storefront/Confirmation/`; the order lines and totals are those
of the checkout. `ConfirmationExtra.ss` is empty and meant for your own lines, like the shop's contact details. An extension
on `SilverShop\StorefrontComponents\Confirmation\ConfirmationView` changes the content: `updateSteps($steps)`,
`updateRows($rows)` and `updateIsEmailed(&$emailed)`.

### Category and product card

Category page on core's own product list: title and text, links to the subcategories, number of products, sort list,
product cards and page numbers. Turn it on with a theme entry, like the cart:
`'silvershop-suite/storefront-components:/parts/category'`.

- One to four columns by the space the page gets, so it also fits next to a sidebar and with larger text.
- The card has the image (or the shop's default product image), title, price ("From" when variations differ) and one
  button:

  | Product | Card shows |
  |---|---|
  | For sale, nothing to choose | "Add to cart"; with the cart part the side cart opens |
  | Something to choose (variations, bundle, personalisation, course, sold by measure, gift voucher) | "Choose options", to the product page |
  | Sold out (silvershop/stock) | "Sold out" on the image, no button |
  | Not for sale, not now, or without a price | No button |

- The first choice in the sort list is the shop's own order (`SilverShop\Page\Product.default_sort`). The names in the
  address (`?sort=price-asc`) are the same in every language. Another order starts at page 1 and keeps the other
  parameters.
- Subcategories hidden from menus are left out. An empty category leads to its parent.
- Everything works without JavaScript; the script applies a sort order as soon as it's chosen, and opens another page or
  order at the products.

| Setting on `SilverShop\StorefrontComponents\Category\CategoryPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / script |
| `sort_options` | `name`, `newest`, `price-asc`, `price-desc` | Name in the address => sort order; `false` leaves one out |

| Setting on `SilverShop\StorefrontComponents\Card\CardPart` | Default | |
|---|---|---|
| `css` | `true` | Load the card's stylesheet where cards are shown |
| `show_button` | `true` | "Add to cart" / "Choose options" on the card |
| `plain_forms` | core's `AddProductForm` | Product forms with nothing to choose; a product with another form gets "Choose options" |
| `choice_products` | gift vouchers | Product types that always need a choice |

Templates live in `parts/category/templates/SilverShop/Storefront/Category/` and
`parts/card/templates/SilverShop/Storefront/Card/`. `ProductCardExtra.ss` is empty and meant for your own buttons on the
image. The cards also work in your own templates, without the category part:

```ss
<% include SilverShop/Storefront/Card/ProductGrid Products=$FeaturedProducts %>
```

### Product page

Photos, title, price, choices, quantity and button, then the text and the site's own content blocks, on core's own product
form. Bundles, courses and gift vouchers use the same page. Turn it on with a theme entry, like the cart:
`'silvershop-suite/storefront-components:/parts/product'`.

- Sizes and colours are buttons, or a list when there are more than ten. Nothing is chosen at the start, so the price says
  "From", except when there is only one value. After a choice the price, photo, product code and button follow.
- Sold-out values stay visible and are marked; with two options the values that don't go together are marked too. They can
  still be chosen: then "This choice is sold out" takes the place of the button.
- The page only says what is true for the product:

  | Product | Page shows |
  |---|---|
  | For sale | The form; with the cart part the side cart opens |
  | Sold out (silvershop/stock) | "Sold out" on the photo and in the place of the form |
  | Not for sale, not now, or without a price | "Can't be ordered online", with the price if there is one |
  | Gift voucher with a free amount | The amount as a number field with its minimum, instead of a price |

- The photos are the product's own (all of them with silvershop-suite/product-gallery) and those of its variations. They
  swipe, and open large. Without a photo there is a tile with an icon, or the shop's default product image.
- Fields that other modules add to core's form (engraving) come below the choices, with their hint and error at the field.
- The server checks every option and required field, whatever the browser does, and refuses a quantity of 0.
- Data for search engines (schema.org) with the price, currency and, when the stock is kept, the availability.
- Everything can be bought without JavaScript. Nothing on the page is about the visitor, so it can be cached.

| Setting on `SilverShop\StorefrontComponents\Product\ProductPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / script |
| `max_buttons` | `10` | An option with more values than this is a list |
| `structured_data` | `true` | Data for search engines; left out when silvershop-suite/seo is installed |

The text about VAT next to the price is the cart's (`tax_note`). Templates live in
`parts/product/templates/SilverShop/Storefront/Product/`. `ProductExtra.ss` is empty and meant for your own lines under the
button, like delivery and returns.

## Optional modules

Each part below appears only when its module is installed. Without the module the page renders without it.

| Module | Adds |
|---|---|
| silvershop-suite/product-gallery | Image gallery with zoom and video on the product page |
| silvershop-suite/colors | Colour swatches for colour variations |
| silvershop-suite/brands | Brand on the product page, brand pages |
| silvershop-suite/reviews | Reviews and star ratings on the product page and cards |
| silvershop-suite/related-products | Related products and upsells |
| silvershop-suite/product-bundles | What's in a bundle |
| silvershop-suite/food-information | Allergens, ingredients and nutrition on the product page |
| silvershop-suite/shippability | Pickup-only notices on the product page and in the cart |
| silvershop-suite/personalisation | Personalisation details on cart, side cart and checkout lines |
| silvershop-suite/order-confirmation | The page after ordering: thank you, payment being confirmed, failed or cancelled |
| silvershop-suite/search | Search page with facets |
| silvershop-suite/wishlist | Wishlist in the account and on the product page |
| silvershop/comparison | Comparison page and tray |

## Customising

- **Colours, fonts, radius, spacing:** override the tokens from `client/src/scss/_tokens-default.scss` on `:root` in
  your own stylesheet.
- **Markup:** copy a template into your theme under the same path (e.g.
  `themes/mytheme/templates/SilverShop/Storefront/Includes/ProductCard.ss`). A theme always wins over this package.
- **Your own stylesheet only:** turn the built-in one off:

  ```yaml
  SilverStripe\CMS\Controllers\ContentController:
    inject_components_css: false
  ```

  The storefront theme does this, because its `theme.css` already contains these styles.

## Scripts

The interactive parts (sticky buy bar, facet drawer, quick view, compare tray, price and stock alerts, wishlist
buttons; not the cart) are driven by the storefront theme's scripts; this package doesn't ship them yet, so
without that theme those parts don't respond.

## Translations

Every string has an English default. The translations (nl, de, fr, it, es) currently ship with the
silvershop-suite/storefront theme and move into this package in a coming release.

## Development

```bash
composer install
vendor/bin/phpunit      # templates compile, optional-module includes are guarded, stylesheet loads
composer run lint
composer run stan

npm install
npm run build           # client/src/scss/components-standalone.scss -> client/dist/components.css
```

## Requirements

Silverstripe CMS 6, SilverShop core ^6.4, PHP 8.3+.

## Licence

BSD-3-Clause. See [LICENSE](LICENSE).

## Credits

Built and maintained by **Remy Vaartjes** (<remy@xd.nl>) — part of the **SilverShop-Suite**.
