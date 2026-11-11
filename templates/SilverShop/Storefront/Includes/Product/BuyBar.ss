<%-- Sticky add-to-cart bar (design rationale §24). Scope: the Product page. One
     component, two placements: ≥900px it slides down under the sticky header,
     <900px it slides up as a bottom bar (buybar.js, CSS §12). Shown only while the
     real buy box (.pdp__actions) is out of view; inert while hidden. It never owns
     cart state — the Add button submits the real product form (form.js-add-to-cart)
     so the cart has a single source of truth; there is no qty control here (the
     button mirrors the buy-box qty: "Add 2 to cart").

     Primary slot mirrors the buy box's three states:
       not canPurchase      → static disabled "Sold out" (.btn--soldout)
       variation product    → "Choose options" (.btn--secondary) that scrolls to +
                              focuses the first unset picker in the buy box; buybar.js
                              flips it to "Add to cart" once every attribute is chosen
                              (the §25 option-sheet modal is DEFERRED)
       plain in-stock       → "Add to cart" (submits the real form)

     Not a heading, not a form: a labelled region. It sits last in <main> (see
     Product.ss) so keyboard users meet the real buy box first. --%>
<div class="buybar" data-buybar role="region" aria-label="<%t SilverShop\Storefront.QuickAddToCart 'Quick add to cart' %>">
    <div class="container buybar__inner">
        <% if $Image %>
            <span class="media media--1 buybar__thumb" aria-hidden="true">$Image.Fill(96,96)</span>
        <% else %>
            <span class="media media--1 buybar__thumb" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span>
        <% end_if %>

        <div class="buybar__text">
            <strong class="buybar__title">$Title.XML</strong>
            <span class="buybar__meta">
                <% if $canPurchase && $StorefrontRequiresChoice %>
                    <%-- Chosen variant, filled in by buybar.js as attributes are picked; the
                         separator stays hidden until there is a variant to show. --%>
                    <span data-buybar-variant></span><span class="buybar__sep" aria-hidden="true" data-buybar-sep hidden>&middot;</span>
                <% end_if %>
                <% if not $canPurchase %>
                    <span class="stock stock--out"><span class="stock__dot" aria-hidden="true"></span><%t SilverShop\Storefront.SoldOut 'Sold out' %></span>
                <% else_if $StorefrontStockBadge %>
                    <span class="stock stock--low"><span class="stock__dot" aria-hidden="true"></span>$StorefrontStockBadge.Label</span>
                <% else %>
                    <span class="stock"><span class="stock__dot" aria-hidden="true"></span><%t SilverShop\Storefront.InStock 'In stock' %></span>
                <% end_if %>
            </span>
        </div>

        <% include SilverShop/Storefront/Includes/PriceTag Class='buybar__price' %>

        <% if not $canPurchase %>
            <% if $StockAlertsEnabled %>
                <%-- Mirrors the buy box's notify primary; re-uses the buy box's #notify-form (notify.js toggles it). --%>
                <button class="btn btn--notify buybar__cta" type="button" data-notify-toggle aria-expanded="false" aria-controls="notify-form"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bell"/></svg> <%t SilverShop\Storefront.NotifyMe 'Notify me' %></button>
            <% else %>
                <button class="btn btn--soldout buybar__cta" type="button" disabled><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-x-circle"/></svg> <%t SilverShop\Storefront.SoldOut 'Sold out' %></button>
            <% end_if %>
        <% else_if $StorefrontRequiresChoice %>
            <%-- Variation product: both buttons render; buybar.js shows exactly one, flipping
                 on whether every attribute is chosen. "Choose options" scrolls to the buy box
                 (the §25 modal is deferred), so it carries no aria-haspopup. --%>
            <button class="btn buybar__cta" type="button" data-buybar-add hidden data-add-label="<%t SilverShop\Storefront.AddToCart 'Add to cart' %>" data-add-label-plural="<%t SilverShop\Storefront.AddNToCart 'Add {count} to cart' %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg> <span data-buybar-add-label><%t SilverShop\Storefront.AddToCart 'Add to cart' %></span></button>
            <button class="btn btn--secondary buybar__cta" type="button" data-buybar-choose><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg> <span data-buybar-choose-label><%t SilverShop\Storefront.ChooseOptions 'Choose options' %></span></button>
        <% else %>
            <button class="btn buybar__cta" type="button" data-buybar-add data-add-label="<%t SilverShop\Storefront.AddToCart 'Add to cart' %>" data-add-label-plural="<%t SilverShop\Storefront.AddNToCart 'Add {count} to cart' %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg> <span data-buybar-add-label><%t SilverShop\Storefront.AddToCart 'Add to cart' %></span></button>
        <% end_if %>
    </div>
</div>
