# SilverShop Storefront Components

The shop pages of [SilverShop](https://github.com/silvershop/silvershop-core) on Silverstripe CMS 6, as parts you turn on
one by one: cart, checkout, the page after ordering, account, category pages, search, brands, compare, signing in, the
product page and the confirmation email. Each part fits inside the site's own header and footer, takes the site's fonts
and colours. Until you turn a part on, installing this package changes nothing.

## Installation

```bash
composer require silvershop-suite/storefront-components
```

Run `dev/build?flush=all` and turn on the parts you want, see below. Without them core's own templates stay in charge.

## Parts

Each part is a folder in `parts/` with its own templates, stylesheet and script, and can be turned on on its own.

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

Put the cart icon in your header with `<% include SilverShop/Storefront/Cart/CartLink %>`, and with the account part the
account icon with `<% include SilverShop/Storefront/Account/AccountLink %>`. Nothing else is needed: the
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

`--silvershop-radius-button` (buttons, chips, the quantity) and `--silvershop-radius-box` (cards and panels) follow
`--silvershop-radius`; set them when your site has, for example, round buttons and square boxes.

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

The checkout needs at least one payment method; without one core shows an error. Paying on invoice, for example, is
`composer require omnipay/manual` and:

```yaml
SilverStripe\Omnipay\Model\Payment:
  allowed_gateways:
    - Manual
```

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
- Another module can add to the delivery choice with an extension on `CheckoutPageController`:
  `updateSilverShopShippingCard(string &$html, $method)` for the card of a method, and on one page
  `updateSilverShopShippingNotice(string &$notice, Address $address, ArrayList $options)` for a text above the options,
  such as "We don't deliver to this address". The address may not be complete yet.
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

#### Nothing to deliver

With only downloads, gift vouchers or courses in the cart the checkout asks one address, as the billing address, and no
delivery method, date or step. The totals have no shipping line, and the page after ordering, the account and the
confirmation email say nothing about delivery or pick-up. One product that does have to be delivered is enough to ask
everything.

Products of silvershop-suite/downloads that are digital and the gift voucher of silvershop/discounts are known. Add your
own product classes:

```yaml
SilverShop\StorefrontComponents\Order\OrderDelivery:
  without_delivery:
    - App\Model\MembershipProduct
```

Or decide per line, with an extension on `SilverShop\Model\OrderItem`:

```php
public function updateNeedsDelivery(bool &$needed): void
{
    if ($this->getOwner()->Product()?->IsService) {
        $needed = false;
    }
}
```

Templates live in `parts/checkout/templates/SilverShop/Storefront/Checkout/`. `CheckoutSummaryExtra.ss` is empty and
meant for your own lines under the order summary.

### After ordering

The pages of silvershop-suite/order-confirmation in the same look as the checkout: thank you, payment being confirmed,
payment failed or cancelled, already paid. Needs that module; turn it on with a theme entry, like the cart:
`'silvershop-suite/storefront-components:/parts/confirmation'`.

- First what happened and the order number, then what happens next, the order with its totals, and the details: delivery
  with the chosen date and time, addresses, payment, contact and VAT number, gift, notes. The text of the checkout page
  (`PurchaseComplete`) is shown on the thank-you page.
- It only says what is true for the order. The confirmation email is mentioned when it was sent, is being sent or follows
  after the payment. silvershop-suite/order-confirmation 1.3 keeps that per order; with an older one it follows from core's
  settings (`SilverShop\Checkout\OrderProcessor.send_confirmation`, `SilverShop\Model\Order.send_receipt`). "What happens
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
`updateRows($rows)` and `updateIsEmailed(&$emailed)`. To change the confirmation email too, see
[below](#your-own-rows-on-the-page-and-in-the-email).

### Account

The customer's account: the orders, one order, the addresses, the details and the password, and the pages of modules
(wishlist, stock alerts) in the same frame. Turn it on with a theme entry, like the cart:
`'silvershop-suite/storefront-components:/parts/account'`. Core keeps deciding which orders are the customer's, and keeps
paying, cancelling and saving.

- The first page is the list of orders, newest first by the day they were ordered, ten to a page: number, date, where it
  stands in words ("Being prepared", "On its way", "Ready for pick-up", "Cancelled"; on invoice "Being prepared, still to
  pay €8.00"), what is in it and the total. Its link goes to the order in the account.
- One order: where it stands, paying what is still open with the payment methods of the checkout (not while a payment is
  being confirmed), the lines, the details as on the thank-you page, the blocks of modules (track and trace, pick-up,
  invoices, downloads, courses, the withdrawal button) and cancelling, which asks first. The same page is a guest's order
  on core's `checkout/order/ID`, for the browser that placed it.
- Addresses: changing an address makes a new one that takes its place, so placed orders keep theirs. Removing one (a form
  that asks first) moves the default to another address.
- Details: only the fields of `profile_fields` are in the form and can be saved. A new email address needs the current
  password, and the old address gets a message about the change.
- Every page is sent with "no-store", so the back button shows nothing after logging out. Everything works without
  JavaScript; with the checkout's script a form is sent once and the focus goes to what is wrong.

| Setting on `SilverShop\StorefrontComponents\Account\AccountPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / the checkout's script |
| `orders_per_page` | `10` | Orders per page |
| `profile_fields` | `FirstName, Surname, Email` | The customer's fields in the details form |
| `email_needs_password` | `true` | A new email address only with the current password |
| `privacy_line` | `true` | A line with the shop's email address for a copy of the data or removing the account |
| `menu` | orders, addresses, details, wishlist, alerts | The menu; a module's page with a `template` is shown in the frame |
| `blocks` | see the class | What modules show, in `above-orders`, `below-orders`, `order-head`, `order-top`, `order-sections`, `order-actions`, `profile` |

`menu` and `blocks` work like the product page's blocks: `sort`, `when` (a module that isn't installed has no such method,
so its item or block is left out) and `false` to leave one out. Templates live in
`parts/account/templates/SilverShop/Storefront/Account/` and `.../Order/`; `AccountPageBody.ss` is the whole account in
one include, for a site that places it in its own layout. `AccountExtra.ss` is empty and meant for your own lines.

### Confirmation email

Core's confirmation and receipt with the words of the thank-you page, as HTML and as plain text. Works with core alone. Turn it
on with a theme entry, like the cart: `'silvershop-suite/storefront-components:/parts/email'`.

- In this order: what happened with the order number, what happens next, a button to the order, the products and totals with
  what is paid or still to pay, the details (delivery or pick-up, addresses, gift, contact, VAT number, notes), the text of
  the checkout page (`PurchaseComplete`), returns and terms, how to reach the shop, who the shop is.
- It only says what is true for the order and what the shop filled in. An order with only downloads has the links and nothing
  about delivery.
- It is in the language of the order.
- The button opens the order without signing in, with silvershop-suite/order-confirmation. Without that module only a customer
  with an account gets it, because core doesn't show a guest's order in another browser.
- **When** it is sent is not up to this part. Best is one email per order, as soon as the order is certain: turn on
  `SilverShop\OrderConfirmation\Email\ConfirmationEmails.enabled` of silvershop-suite/order-confirmation 1.3. Then the chosen time is
  in this email and silvershop-suite/delivery-scheduling 1.3 doesn't send its own, and the short "payment received" for money that
  arrives later has the same look. Without it core decides: the receipt when an order is paid (`SilverShop\Model\Order.send_receipt`,
  on), the confirmation when it is placed (`SilverShop\Checkout\OrderProcessor.send_confirmation`, off).
- The subject stays core's. With silvershop-suite/order-notifications on the status "Paid" the customer gets two emails about the
  same thing.
- Emails that core sends from the CMS don't use the site's themes, so they are still core's own. Those of order-confirmation do.

| Setting on `SilverShop\StorefrontComponents\Email\EmailPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry. `true`: your theme has the email templates itself, copied from `parts/email/templates/SilverShop/Model` and `.../OrderConfirmation/Email` (one line each) |
| `colour` | `'#222222'` | The shop's colour, for the button and the links. The text on it and the colours for dark mode follow, and can always be read |
| `embed_logo` | `true` | Send the logo along, so it also shows when the mail program blocks images |
| `food_information` | `false` | Allergens and storage under each product (silvershop-suite/food-information) |
| `returns_for_business` | `false` | Also tell a customer with a VAT number about the right of withdrawal: that it is for consumers |

```yaml
SilverShop\StorefrontComponents\Email\EmailPart:
  colour: '#8a1538'
```

| In the email | Comes from |
|---|---|
| Logo, name, address, phone, email address, VAT number | silvershop-suite/store-profile. Without it: the site's title and the address the email comes from (not a no-reply address) |
| Company number | silvershop-suite/invoicing |
| Right of withdrawal, with a link and the products that are excluded | silvershop-suite/withdrawal 2.0 |
| Terms | The page in core's shop settings |
| VAT included or excluded | The cart's `tax_note` |

A logo has to be a png, jpg, gif or webp: mail programs don't show an svg, so then the email has the shop's name.

**Your own templates.** They live in `parts/email/templates/SilverShop/Storefront/Email/`; copy the one you want to change to the
same path in your own templates. `EmailExtra.ss` and `EmailExtraPlain.ss` are empty and meant for your own lines at the end.
Styles are on the elements, because mail programs drop stylesheets: `style="$SilverShopEmailStyle('text')"`. Change them all in one
place with an extension on `SilverShop\StorefrontComponents\Email\EmailStyles`: `updateStyles(array &$styles)`.

A site that has its own `SilverShop/Model/Order_ConfirmationEmail.ss` or `Order_ReceiptEmail.ss` keeps those, as long as its theme
is listed first. These two emails no longer use core's shared header and footer (`SilverShop/Includes/OrderEmailHeader` and
`OrderEmailFooter`). Your own versions of those stay in use for all other emails; move what you want to keep here to
`EmailHeader.ss` and `EmailFooter.ss`.

**Look at it without sending.** `/dev/order-email` shows every case with made-up data, and the last orders of the shop, in light,
dark and plain text. It works before the part is on. Administrators only, and it doesn't exist on a live site.

#### Your own rows, on the page and in the email

A site or module adds data, not markup. The page shows it in its own look, the email as HTML and as plain text. Put the extension
on `OrderView` for both, or on `ConfirmationView` (page) or `OrderEmail` (email) for one of them:

```yaml
SilverShop\StorefrontComponents\Order\OrderView:
  extensions:
    - App\Extension\WarrantyExtension
```

```php
class WarrantyExtension extends Extension
{
    public function updateRows(ArrayList $rows): void
    {
        // Add one. Link and LinkTitle are optional.
        $rows->push(ArrayData::create([
            'Name' => 'warranty',
            'Label' => 'Warranty',
            'Lines' => ['Two years'],
            'Link' => '/warranty',
            'LinkTitle' => 'What is covered',
            'Sort' => 45,
        ]));
        // Change, move and remove one. An order doesn't have every row.
        if ($contact = $rows->find('Name', 'contact')) {
            $contact->Lines = [$this->getOwner()->Order()->Email];
            $contact->Sort = 5;
        }
        $rows->remove($rows->find('Name', 'notes'));
    }
}
```

| Row | Sort | |
|---|---|---|
| `delivery` | 10 | Method, chosen time, store |
| `delivery-address` | 20 | |
| `payment` | 30 | Only on the page; in the email it is under the total |
| `contact` | 40 | |
| `billing-address` | 50 | |
| `gift` | 60, in the email 30 | |
| `notes` | 70 | |

Lines are plain text and are made safe for you. `updateSteps(ArrayList $steps)` does the same for "What happens next", each with a
`Name` (`pay`, `prepare`, `hand-over`) and a `Text`. `pay` is the shop's own text for a payment method, such as the account number for a
bank transfer (`SilverShop\OrderConfirmation\Email\PaymentText.texts`). On `OrderEmail` there are also `updateLineDetails(array &$details, OrderItem $item)`
for text under a product, and `updateLink(string &$link)` for the address behind the button.

### Category and product card

Category page on core's own product list: title and text, links to the subcategories, number of products, sort list,
product cards and page numbers. Turn it on with a theme entry, like the cart:
`'silvershop-suite/storefront-components:/parts/category'`.

- One to four columns by the space the page gets, so it also fits next to a sidebar and with larger text.
- The card has the image (or the shop's default product image), title, price ("From" when variations differ, or what has
  to be chosen for a bundle) and one button:

  | Product | Card shows |
  |---|---|
  | For sale, nothing to choose | "Add to cart"; with the cart part the side cart opens |
  | Something to choose (variations, bundle, personalisation, course, sold by measure, gift voucher) | "Choose options", to the product page |
  | Sold out (silvershop/stock) | "Sold out" on the image, no button |
  | Not for sale, not now, or without a price | No button |

- With optional modules the card also has the brand above the title, the stars with the number of reviews, the price per
  kilo or metre, the old price (when `show_old_price` is on), colour dots with their names for a screen reader, and at
  most one badge on the image: the first of sold out, made to order, only a few left (`low_stock_threshold`) and sale.
  "In-store pickup only" is a line under the price. `facts` says which is a badge, a line or nothing:

  ```yaml
  SilverShop\StorefrontComponents\Card\CardPart:
    facts:
      made-to-order: line   # under the price instead of on the image
      sale: false           # no "Sale" badge
      digital: line         # "Digital download" (silvershop-suite/downloads)
  ```

- What the cards of a list need from the database (photos, variations, sale prices, brands, numbers of reviews,
  colours) is asked once for the whole list, not once per card. The stars come from the average that
  silvershop-suite/reviews keeps on the product.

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
| `sort_options` | `name`, `newest`, `price-asc`, `price-desc`, `rating` | Name in the address => sort order; `false` leaves one out. An order on a field products don't have is left out: "Best rated" (`rating`) needs silvershop-suite/reviews |

| Setting on `SilverShop\StorefrontComponents\Card\CardPart` | Default | |
|---|---|---|
| `css` | `true` | Load the card's stylesheet where cards are shown |
| `show_button` | `true` | "Add to cart" / "Choose options" on the card |
| `plain_forms` | core's `AddProductForm` | Product forms with nothing to choose; a product with another form gets "Choose options" |
| `choice_products` | gift vouchers | Product types that always need a choice |
| `facts` | badges: sold out, made to order, low stock, sale; line: pickup only | `badge`, `line` or `false` per fact, see above |
| `max_colours` | `5` | Colour dots on a card; "+2" for the rest |

The card's photo has the product's photo shape (square by default, see [Photo shape](#photo-shape)).

Templates live in `parts/category/templates/SilverShop/Storefront/Category/` and
`parts/card/templates/SilverShop/Storefront/Card/`. `ProductCardExtra.ss` is empty and meant for your own buttons on the
image. The cards also work in your own templates, without the category part:

```ss
<% include SilverShop/Storefront/Card/ProductGrid Products=$FeaturedProducts %>
```

#### Cached cards (silvershop-suite/card-cache)

The grid keeps its cards with card-cache (1.2 or later) when that is on and its template is this part's card, which is
card-cache's default since 1.2:

```yaml
SilverShop\CardCache\ProductCardCacheExtension:
  enabled: true
  card_template: 'SilverShop/Storefront/Card/ProductCard'
```

- A kept card is built again when something it shows changes without an edit of the product: price, "From", old price,
  badge, lines, button, brand, stars, colours and photo shape are in its fingerprint, with `CardPart::TEMPLATE_VERSION`.
  A new version of this package that changes the card raises that version, so a site needs no `cache_version` bump for
  it. Your own copy of the card template does need one.
- A card is kept per currency when the visitor's differs from the shop's. Nothing about the visitor is in a card: the
  security token in its add-to-cart address is filled in for each visitor.
- The stylesheets are loaded by the grid, not by the card.

### Brands

The pages of silvershop-suite/brands. Turn them on with a theme entry:
`'silvershop-suite/storefront-components:/parts/brands'`.

- All brands: a bar of letters, the featured brands, then every brand under its first letter with its logo (or that
  letter) and the number of products. "É" stands under E, "3M" under "#" at the end.
- A brand's page: its picture, logo, text and website, then its products as the category part's list, with page numbers.

| Setting on `SilverShop\StorefrontComponents\Brands\BrandsPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css` | `true` | Load the part's stylesheet (and the card's and the list's) |

Templates live in `parts/brands/templates/SilverShop/Storefront/Brands/`. `BrandsPageBody.ss` and `BrandPageBody.ss` are
the pages in one include, for a site with its own layout for them. `BrandsHeadTop.ss` is empty and meant for your own
lines above the title, such as a breadcrumb: the page with all brands has bands as wide as the window, so don't put it in
a container.

### Compare

Products side by side, with silvershop/comparison (4.1 or later). Turn it on with a theme entry:
`'silvershop-suite/storefront-components:/parts/compare/pages'`. Mind the `/pages`: the folder is apart, so that a site
without this entry keeps its own page. The site needs one page of the type "Product Comparison Page".

- A "Compare" button on the product page.
- A bar at the bottom of the window with what was chosen, on every page but the compare page. It can be made small. Put
  `<% include SilverShop/Storefront/Compare/CompareTray %>` at the end of your `Page.ss` and it is there at once; without that
  the script adds it.
- The page: photo, price, stock and button of each product, with the module's features in rows under them. Rows that differ are
  marked, and "Show differences only" hides the rest. On a small screen the products scroll sideways.
- "Copy link" gives an address that opens the page with the same products for somebody else.
- Without script the buttons and links open the page.

| Setting on `SilverShop\StorefrontComponents\Compare\ComparePart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet and script |

At most four products at a time; change that with the module's own setting (0: no limit):

```yaml
SilverShop\Comparison\Pagetypes\ProductComparisonPage:
  max_product_comparisons: 3
```

For a button on the product cards, put this in your own `SilverShop/Storefront/Card/ProductCardExtra.ss`:
`<% include SilverShop/Storefront/Compare/CompareButton IconOnly=true %>`. With `ExtraClass='my-button'` it gets your class
instead of the part's look.

What happened is read out to screen readers. To show it in a message of your own, listen for `silvershop:compare:updated` on
the document (the text is in `event.detail.message`) and call `event.preventDefault()`.

Templates live in `parts/compare/templates/SilverShop/Storefront/Compare/`. `ComparePageBody.ss` is the whole page, for a site
with a layout of its own.

### Sign in and create an account

Silverstripe's own sign-in pages and, with silvershop-suite/auth, creating an account. Turn them on with a theme entry:
`'silvershop-suite/storefront-components:/parts/signin/pages'`. Mind the `/pages`: the folder is apart, so that a site without
this entry keeps its own sign-in pages.

- Sign in, with create an account beside it. On a small screen they are two tabs; a link to `Security/login#register` opens the
  second, and so does a mistake in that form.
- A page of its own to create an account (`/register`), a forgotten password, a new password and confirming signing out.
- A button that shows the password, and how strong a new one is. Without script the forms work the same.
- What is wrong stands at its field, and the focus goes there.
- With silverstripe/mfa its second step gets the page to itself, in the same look: setting it up, the code and the recovery
  codes.

silverstripe/login-forms, which comes with the CMS, shows these pages in its own look and then this part does nothing.
silvershop-suite/auth turns that off; without it, remove the extension `SilverStripe\LoginForms\EnablerExtension` from
`SilverStripe\Security\Security`. Signing in to the CMS goes through the same page.

```yaml
SilverShop\StorefrontComponents\SignIn\SignInPart:
  # The promises under the page: turn on what is true for the shop
  promises:
    encrypted: true   # Encrypted connection
    privacy: false    # We never sell your data
    returns: false    # 30-day returns on every order
    help: false       # Help when you need it
```

Templates live in `parts/signin/templates/SilverShop/Storefront/SignIn/`. `SignInPageBody.ss`, `RegisterPageBody.ss` and
`SecurityPageBody.ss` are the whole pages, for a site with a layout of its own.

Two pieces are includes of their own, so a site can say it in its own words without copying the page. Put a file with the same
path in `app/templates/` (with `/app` first in the list of themes); an empty file leaves the piece out:

| File in `app/templates/` | What it is |
|---|---|
| `SilverShop/Storefront/SignIn/SignInTrust.ss` | The promises under the page |
| `SilverShop/Storefront/SignIn/SignInBenefits.ss` | What an account is good for, beside the form to create one |

### Search and filters

The search page of silvershop-suite/search with this package's cards, and that module's filters on the search page and
the category page. Turn the search page on with a theme entry: `'silvershop-suite/storefront-components:/parts/search'`.
The filters on the category page come with the category part as soon as silvershop-suite/search is installed.

- Title, a search field, and the category part's list: "7 results for “mug”", sort list, cards and page numbers. Without words every product shows, so the page also works as "all products with filters".
- The filters are one form (GET): a group with a name per filter, a checkbox per value with its number of products, a
  colour dot with the name for a colour. Every filter the module has shows, also those of other modules (brand, rating,
  colour, in stock); none that it doesn't have. A filter folds under its name; after 8 values the rest is under "Show
  more".
- The active filters are links above the list, each removing one value, with "Clear all" behind them. Search words and
  order stay.
- Nothing found: a tip, "View all products" and the shop's main categories. Filters without a result: "Clear the
  filters", with the filters still there.
- With room, the filters are a column beside the list that stays in view (`--silvershop-filters-width`). Narrow, a
  "Filters" button above the list opens them in a panel from the side, which stays open while the visitor chooses;
  without the script they fold out above the list.
- Without JavaScript everything works with a button ("Show products"). The browser then sends `brand[]=5&brand[]=8`;
  the part turns that into the module's `brand=5,8`. With the script a filter applies at once and the list is replaced
  without loading the page: the address follows (back button), the focus stays and the new number is read out. Other
  scripts hear `silvershop:listing:updated` on `document` (`detail.container`).
- The sort names on the search page are the search module's (`?sort=price_asc`), because its engine adapters read
  them.

| Setting on `SilverShop\StorefrontComponents\Search\SearchPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / script (search page and filters) |
| `category_filters` | `true` | The filters on the category part's page |
| `category_hide` | `[category]` | Filters left out on the category page: the links to the subcategories do that |
| `visible_options` | `8` | Values per filter before "Show more"; `0` shows all |
| `empty_categories` | `8` | Categories offered when nothing was found; `0` offers none |
| `sort_options` | `newest`, `price_asc`, `price_desc`, `title` | Sort list besides the search's own order; `false` leaves one out |

Templates live in `parts/search/templates/SilverShop/Storefront/Search/`. A site with its own layout for the search page
shows the part with `<% include SilverShop/Storefront/Search/SearchPageBody %>`. The list on both pages is
`SilverShop/Storefront/Category/CategoryProducts`; `SilverShop/Storefront/Category/CategoryListing` is the category's
list with its filters in one include, for a site with its own layout for the category page.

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
  | Bundle (silvershop-suite/product-bundles) | What is in it and its choices, with how many to choose at each. "From" with the lowest price it can be ordered for: the cheapest of what has to be chosen, without what is sold out. Sold out when too little is left to choose from |
  | Sold by measure (silvershop-suite/decimal-quantity) | The price per unit, and one field for the amount with its unit, steps, minimum and maximum. "1,5" and "1.5" are the same. With variations it is sold per whole unit |
  | Course (silvershop-suite/courses) | The dates to come as choices; a full one can't be booked |

- The price of a bundle follows the choices. The server works it out, the same way as the cart: the script asks for it at
  the product's address + `/SilverShopBundlePrice`. What the same products cost separately is only shown when it is clear
  which ones they are.
- Saving to the wishlist happens in the background, so the choices stay. After a form that loads the page again (a review, a
  question) the product form is filled in as it was; the browser keeps that for the tab, for ten minutes at most.
- The photos are the product's own (all of them with silvershop-suite/product-gallery) and those of its variations. They
  swipe, and open large. Without a photo there is a tile with an icon, or the shop's default product image.
- Videos of the gallery are between the photos. Nothing is loaded from YouTube or Vimeo before a click. On a site with
  silvershop-suite/cookieconsent or xddesigners/silverstripe-cookieconsent the visitor first reads where the video comes
  from, until marketing cookies are allowed. With another tool for consent, listen to the event `silvershop:product:video`
  on the document and call `preventDefault()` while there is no consent.
- Fields that other modules add to core's form (engraving) come below the choices, with their hint and error at the field.
- The server checks every option and required field, whatever the browser does, and refuses a quantity of 0.
- With silvershop/stock, who wants more than there are hears how many are left, here and in the cart. What is in somebody
  else's cart doesn't count as left (`ProductStockExtension.pending_cart_max_age_mins` of that module says for how long).
- Optional modules show their piece in one of five places, see [below](#blocks-on-the-product-page). What they say about
  one variation (only 2 left, sale, pickup only) follows the choice.
- Data for search engines (schema.org) with the price, currency and, when the stock is kept, the availability.
- Everything can be bought without JavaScript. Nothing of this part is about the visitor, so the page can be cached, with
  two exceptions: see [below](#cached-pages).

| Setting on `SilverShop\StorefrontComponents\Product\ProductPart` | Default | |
|---|---|---|
| `enabled` | `null` | `null`: follow the theme entry; `true` / `false` forces it |
| `css`, `js` | `true` | Load the part's stylesheet / script |
| `max_buttons` | `10` | An option with more values than this is a list |
| `blocks` | see below | What modules and the site show on the page |
| `structured_data` | `true` | Data for search engines; left out when silvershop-suite/seo is installed |
| `photo_shape` | `null` | The shop's photo shape, see [below](#photo-shape); `null`: the stylesheet's (square) |
| `photo_shapes` | `square`, `portrait`, `landscape`, `natural` | The shapes to choose from: name => `width:height`, or `auto` for the photo's own; `false` leaves one out |

The text about VAT next to the price is the cart's (`tax_note`). Templates live in
`parts/product/templates/SilverShop/Storefront/Product/`. `ProductExtra.ss` is empty and meant for your own lines under the
button, like delivery and returns.

A site that shows the product in a template of its own (a content block, for example) needs one include:

```ss
<div class="silvershop-ui silvershop-product-page $SilverShopContainerClass" data-silvershop-product>
    <% include SilverShop/Storefront/Product/ProductPageBody %>
</div>
```

A product shown later in another page, like a quick view on a category page, gets `data-silvershop-product="preview"` and
the address of its own page in `data-silvershop-product-link`. After putting it in the page, load the part's stylesheet and
script there if they aren't yet, and send `document.dispatchEvent(new CustomEvent('silvershop:product:added'))`: the script
sets up each product once. In a preview the choices aren't filled in again after another form and the reviews link isn't
followed on the page; saving to the wishlist comes back to the product's own page (`BackURL`). After that the wishlist block
sends `silvershop:product:wishlist` (bubbles, `detail`: `id`, `isSaved`), for a count in the site's header.

#### Photo shape

The photos of a product have a frame: square unless a shape is set. "Photo shape" in the CMS, on a product (next to its
photo) and on a category (under the text):

| Shape | Frame | The photo |
|---|---|---|
| Square (1:1) | square | Whole, on a light tint, on the product page; cut to fill the frame on a card |
| Portrait (4:5) | taller than wide | Cut to fill the frame: the edges of a photo with another shape fall off |
| Landscape (4:3) | wider than tall | Cut to fill the frame, the same way |
| As uploaded | none | Its own shape, whole. On the page a very tall one is no higher than the window; on cards the titles still line up |
| (empty) | | Like its category |

- **Which one counts:** the product's own; else its category (the page it is in) or the nearest category above that, up
  to the first page that isn't a category; else the other categories it is in (core's "Additional categories"), each
  with the ones above it, the first in the site tree that has one; else the shop's default (`photo_shape`).
- The same shape on the product page, the quick view and every product card, so a category's list looks even. A product
  with a shape of its own stands out in it, on purpose.
- Enlarged, a photo is always whole. The small photos under the large one stay square: they are buttons to pick a photo,
  and a row of the same size stays tidy. The picture of a video is always whole.
- The product page keeps the uploaded photo (`FitMax(1200,1200)`) and frames it in CSS. A card gets its photo cut to the
  shape by the server (`FillMax(600,750)` for portrait, `ScaleMaxWidth(600)` as uploaded): one file per size, the same
  number as before, and no more than the card shows.
- The field is in the CMS when the product or the category part is on. It is a code, not translated (Fluent's
  `field_exclude`). Without a category or default with a shape there is no extra query; with them all categories are
  read once per request, never once per card. card-cache stores the shape in its fingerprint, so a card follows a
  change of its category.

Each shape is a class that sets two variables, which the frame uses:

| Variable | Default | |
|---|---|---|
| `--silvershop-photo-ratio` | `1` | Width / height of the frame |
| `--silvershop-photo-fit` | `contain` (page), `cover` (card) | `contain`: the whole photo on the tint; `cover`: fills the frame |

Classes: `silvershop-product-images--portrait` on the photos of the product page, `silvershop-card--portrait` on a card;
the same for `square`, `landscape` and
`natural`. A product without a shape gets no class, so a theme sets the default for the whole shop in one line:

```css
:root { --silvershop-photo-ratio: 4 / 5; --silvershop-photo-fit: cover; }
```

The cards then cut their square photo to that frame. The YAML way gives them a photo cut from the whole one, which keeps
more of it:

```yaml
SilverShop\StorefrontComponents\Product\ProductPart:
  photo_shape: portrait
```

A theme changes one shape on its class, for example portrait photos whole instead of cut:

```css
.silvershop-product-images--portrait { --silvershop-photo-fit: contain; }
```

A shape of your own: give it a ratio, a class and a name in your language files
(`SilverShop\StorefrontComponents\Product\ProductPart.PhotoShape_tall`).

```yaml
SilverShop\StorefrontComponents\Product\ProductPart:
  photo_shapes:
    tall: '2:3'
    natural: false
```

```css
.silvershop-product-images--tall,
.silvershop-card--tall { --silvershop-photo-ratio: 2 / 3; --silvershop-photo-fit: cover; }
```

#### Blocks on the product page

| Block | Place, sort | Shows | Module |
|---|---|---|---|
| `brand` | `above-title` 10 | Name, with a link to its page | silvershop-suite/brands |
| `rating` | `below-title` 10 | Stars, average and number of approved reviews | silvershop-suite/reviews |
| `sale` | `below-price` 10 | "Sale", for a lower price that everybody gets now | silvershop/discounts with `SpecificPricingExtension` |
| `bundle-price` | `below-price` 20 | "Separately €47", when the same products cost more one by one | silvershop-suite/product-bundles |
| `back-in-stock` | `below-button` 5 | "Notify me when it's back", for the product, size or date that is sold out | silvershop-suite/stock-alerts with silvershop/stock |
| `made-to-order` | `below-button` 10 | The status with its lead time | silvershop-suite/product-status |
| `low-stock` | `below-button` 20 | "Only 3 left", once `low_stock_threshold` is set | silvershop/stock |
| `pickup-only` | `below-button` 30 | "In-store pickup only", with the shop's reason | silvershop-suite/shippability |
| `digital` | `below-button` 40 | "Digital download" | silvershop-suite/downloads |
| `wishlist` | `below-button` 50 | The module's own button | silvershop-suite/wishlist |
| `compare` | `below-button` 55 | "Compare", with the [compare part](#compare) on | silvershop/comparison |
| `colours` | `below-button` 60 | The colours it is made of; colours to choose have a dot in the form | silvershop-suite/colors |
| `selling-points` | `below-button` 70 | The shop's own points for the product page | silvershop-suite/usp |
| `description` | `sections` 10 | The product's text | |
| `bundle` | `sections` 20 | What is in the bundle and what there is to choose, with a photo and link | silvershop-suite/product-bundles |
| `food` | `sections` 30 | Ingredients and allergens, also of a variation with its own | silvershop-suite/food-information |
| `up-sells`, `related` | `sections` 40 and 60 | Product cards | silvershop-suite/related-products |
| `reviews` | `sections` 50 | The module's own list, form and questions; the stars below the title link to it | silvershop-suite/reviews |

Without the module, or with nothing to show, a block leaves nothing behind. A site changes the list in its own settings:

```yaml
SilverShop\StorefrontComponents\Product\ProductPart:
  blocks:
    related: false            # leave one out
    low-stock:
      place: below-price      # move one
    size-guide:               # add one: app/templates/App/Product/SizeGuide.ss
      place: below-button
      sort: 50
      when: SizeGuide         # a field or method of the product or the page; skipped without a value
      template: 'App/Product/SizeGuide'
```

A module adds its own block the same way, in its own `_config`. That does nothing on a site without this package:

```yaml
---
Name: silvershop-warranty-product-page
---
SilverShop\StorefrontComponents\Product\ProductPart:
  blocks:
    warranty:
      place: sections
      sort: 35
      when: WarrantyText
      template: 'SilverShop/Warranty/Includes/ProductWarranty'
```

The template has the product page as its scope, and `$BlockName`. Markup for a section that looks like the others:

```ss
<section class="silvershop-product-section" aria-labelledby="warranty">
    <h2 class="silvershop-product-section__title" id="warranty">Warranty</h2>
    <div class="silvershop-product-section__text">$WarrantyText</div>
</section>
```

A block called `reviews` with `id="reviews"` in its markup gets a link from the stars. Fields that the customer fills in
are not blocks: add them to core's form with `updateAddProductForm`. Keep everything about the visitor out of a block when
the page is cached.

##### Cached pages

The wishlist button says whether this visitor saved the product, and the review and question forms of a customer who is
logged in hold that customer's name and email address. Both are the modules' own markup. Silverstripe never caches a page
with these forms by itself. A site that does that anyway, for logged-in visitors too, leaves the blocks out:

```yaml
SilverShop\StorefrontComponents\Product\ProductPart:
  blocks:
    wishlist: false
    reviews: false
```

The back-in-stock form never fills in an address. With the cart part on, it also works on a page that was cached with the
security token of someone else.

Two settings on `SilverShop\StorefrontComponents\Card\CardPart` say what the page may claim:

| Setting | Default | |
|---|---|---|
| `low_stock_threshold` | `0` | Say how many are left from this number down, e.g. `5`. `0`: never, because not every shop wants to show its stock |
| `show_old_price` | `false` | The old price, crossed out, on sale. Check the law first: in the EU it has to be the lowest price of the last 30 days, and the shop doesn't keep those |

## Optional modules

Each part below appears only when its module is installed. Without the module the page renders without it.

| Module | Adds |
|---|---|
| silvershop-suite/product-gallery | More photos and videos on the product page, also per variation |
| silvershop-suite/colors | Colour swatches for colour variations, and the colours of a product; colour dots on cards |
| silvershop-suite/brands | Brand on the product page and cards, brand pages |
| silvershop-suite/reviews | Reviews and star ratings on the product page and cards; "Best rated" in the sort list |
| silvershop-suite/related-products | Related products and upsells |
| silvershop-suite/product-bundles | What's in a bundle, its choices and the price with them; from 1.2 also what was chosen on cart, checkout and order lines |
| silvershop-suite/decimal-quantity | Sold by the metre or kilo: price per unit and an amount with decimals, in the notation of the shop's prices (`ShopCurrency.decimal_delimiter`) from the product page to the order. "1,5" and "1.5" are both understood |
| silvershop-suite/courses | The dates of a course as choices, a full one with the form for its waitlist (silvershop-suite/stock-alerts); nothing to deliver |
| silvershop-suite/stock-alerts | "Notify me when it's back" for what is sold out |
| silvershop-suite/food-information | Allergens, ingredients and nutrition on the product page |
| silvershop-suite/shippability | Pickup-only notices on the product page, cards and in the cart |
| silvershop-suite/product-status | "Made to order" with the lead time on the product page, as a badge on cards |
| silvershop-suite/downloads | "Digital download" on the product page, the links in the confirmation email |
| silvershop-suite/usp | The shop's own selling points on the product page |
| silvershop-suite/personalisation | Fields on the product page, and their details on cart, side cart and checkout lines and in the confirmation email |
| silvershop-suite/order-confirmation | The page after ordering: thank you, payment being confirmed, failed or cancelled; in the confirmation email a button that works without signing in |
| silvershop-suite/withdrawal | The right of withdrawal in the confirmation email, from 2.0 |
| silvershop-suite/store-profile | The shop's logo, address and contact details in the confirmation email |
| silvershop-suite/search | The search page with cards, and filters on the search and category pages |
| silvershop-suite/wishlist | Wishlist in the account and on the product page |
| silvershop/comparison | Products side by side, a bar with what was chosen and a compare button, see [Compare](#compare) |
| silvershop/stock | "Sold out" and "Only 3 left" on the product page and cards |
| silvershop/discounts | With its specific prices: "Sale" and the old price on the product page and cards |
| silvershop-suite/card-cache | Product cards kept as HTML, see [Cached cards](#cached-cards-silvershop-suitecard-cache) |

## Customising

- **Colours, corners, sizes:** set the variables of `parts/base/client/base.css` (`--silvershop-accent`,
  `--silvershop-radius`, ...) in your own stylesheet.
- **Markup:** copy a template to the same path in your own theme or in `app/templates` (e.g.
  `themes/mytheme/templates/SilverShop/Storefront/Card/ProductCard.ss`), with your theme listed before the parts.
- **Your own stylesheet or script only:** each part has the settings `css` and `js`.

## Translations

Every text has an English default and comes in Dutch, German, French, Italian and Spanish (`lang/`).

## Development

```bash
composer install
vendor/bin/phpunit
composer run lint
composer run stan
```

## Requirements

Silverstripe CMS 6, SilverShop core ^6.4, PHP 8.3+.

## Licence

BSD-3-Clause. See [LICENSE](LICENSE).

## Credits

Built and maintained by **Remy Vaartjes** (<remy@xd.nl>) — part of the **SilverShop-Suite**.
