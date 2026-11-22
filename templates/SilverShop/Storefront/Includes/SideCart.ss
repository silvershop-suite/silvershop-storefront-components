<%-- ==========================================================================
     Mini-cart drawer (side-cart). Rendered globally by Page.ss so the header
     cart trigger ([data-minicart-open] in Header/Actions.ss) can open it on any
     page. Server-rendered from the current cart ($Cart = core ViewableCartExtension),
     so it is the single source of truth: the add-to-cart AJAX (client/src/js/cart.js)
     re-fetches the cart link and swaps this markup in — no cart state is duplicated
     in JS. Degrades to nothing interactive without JS (the header cart link still
     navigates to the cart page).
     Per work/storefront-design/minicart-demo.html.
     ========================================================================== --%>
<aside class="silvershop-sidecart" id="minicart" role="dialog" aria-modal="true" aria-labelledby="minicart-title" tabindex="-1" data-minicart>
    <div class="silvershop-sidecart__head">
        <h2 class="silvershop-sidecart__heading" id="minicart-title">
            <%t SilverShop\Storefront.YourCart "Your cart" %>
            <% if $Cart %><span class="silvershop-sidecart__count" data-minicart-count><% with $Cart %><% if $Items.Count > 1 %><%t SilverShop\Storefront.CartItemsPlural "{count} items" count=$Items.Count %><% else %><%t SilverShop\Storefront.CartItemsSingular "1 item" %><% end_if %><% end_with %></span><% end_if %>
        </h2>
        <button class="icon-btn" type="button" data-minicart-close aria-label="<%t SilverShop\Storefront.CloseCart "Close cart" %>">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"/></svg>
        </button>
    </div>

    <% if $Cart %>
        <div class="silvershop-sidecart__body">
            <ul class="silvershop-sidecart__items">
                <% with $Cart %>
                    <% loop $Items %>
                        <% if $ShowInTable %>
                            <li class="silvershop-sidecart__item line line--editable">
                                <div class="line__media silvershop-sidecart__image">
                                    <a class="silvershop-sidecart__image-link" href="$Link" tabindex="-1" aria-hidden="true">
                                        <% if $Image %>
                                            <img src="$Image.Fill(128,128).URL" alt="" loading="lazy" width="64" height="64">
                                        <% else %>
                                            <span class="media media--1" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span>
                                        <% end_if %>
                                    </a>
                                </div>
                                <div class="line__body silvershop-sidecart__item-body">
                                    <p class="line__title silvershop-sidecart__title"><a class="silvershop-sidecart__title-link" href="$Link">$TableTitle</a></p>
                                    <% if $SubTitle %><p class="line__variant silvershop-sidecart__subtitle">$SubTitle</p><% end_if %>
                                    <%-- Piece price under the title so the line total on the right needs no mental
                                         math: per-unit price for a measure line, "N × price" for multiples, nothing
                                         for a single whole unit (its total already equals its unit price). --%>
                                    <% if $IsDecimalLine %>
                                        <p class="line__unit silvershop-sidecart__unit-price">$UnitPrice.Nice / $DecimalQuantityUnit</p>
                                    <% else_if $Quantity > 1 %>
                                        <p class="line__unit silvershop-sidecart__unit-price">$Quantity &times; $UnitPrice.Nice</p>
                                    <% end_if %>
                                    <% if $ModuleExists('silvershop-suite/personalisation') %><% include SilverShop/Personalisation/Includes/PersonalisationLineSummary %><% end_if %>
                                </div>
                                <p class="line__price silvershop-sidecart__quantityprice"><span class="silvershop-sidecart__line-total">$Total.Nice</span></p>
                                <div class="line__controls">
                                    <% if $IsDecimalLine %>
                                        <%-- Decimal "sold by measure" line (silvershop-suite/decimal-quantity): an editable
                                             fractional input posting quantitydecimal to the set action (the ± stepper can't
                                             express 1.95 kg). No-JS submits the form (full reload); cart.js commits on change
                                             and refreshes the drawer in place. --%>
                                        <form class="qty qty--sm qty--decimal js-decimal-qty silvershop-sidecart__quantity-decimal" method="post" action="$DecimalSetLink" role="group" aria-label="<%t SilverShop\Storefront.QuantityFor "Quantity for {title}" title=$TableTitle %>">
                                            <input class="qty__input silvershop-sidecart__quantity" type="number" name="quantitydecimal" value="$Quantity" min="$DecimalQuantityMin" step="$DecimalQuantityStep"<% if $DecimalQuantityMax %> max="$DecimalQuantityMax"<% end_if %> inputmode="decimal" aria-label="<%t SilverShop\Model\Order.Quantity "Quantity" %>" data-cart-qty-decimal data-decimal-set-url="$DecimalSetLink">
                                            <% if $DecimalQuantityUnit %><span class="qty__unit silvershop-sidecart__quantity-unit">$DecimalQuantityUnit</span><% end_if %>
                                        </form>
                                    <% else %>
                                        <div class="qty qty--sm" role="group" aria-label="<%t SilverShop\Storefront.QuantityFor "Quantity for {title}" title=$TableTitle %>" data-cart-qty data-set-quantity-url="$setQuantityLink">
                                            <a class="qty__btn" href="$removeLink" data-cart-qty-dec aria-label="<%t SilverShop\Cart\ShoppingCart.DecreaseQuantity "Decrease quantity" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-minus"/></svg></a>
                                            <input class="qty__input silvershop-sidecart__quantity" type="number" value="$Quantity" min="1" step="1" inputmode="numeric" aria-label="<%t SilverShop\Model\Order.Quantity "Quantity" %>" data-cart-qty-input>
                                            <a class="qty__btn" href="$addLink" data-cart-qty-inc aria-label="<%t SilverShop\Cart\ShoppingCart.IncreaseQuantity "Increase quantity" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-plus"/></svg></a>
                                        </div>
                                    <% end_if %>
                                    <a class="line__remove silvershop-sidecart__remove" href="$removeAllLink" data-cart-remove aria-label="<%t SilverShop\Cart\ShoppingCart.RemoveTitle "Remove &quot;{Title}&quot; from your cart." Title=$TableTitle %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-trash"/></svg> <%t SilverShop\Generic.Remove "Remove" %></a>
                                </div>
                            </li>
                        <% end_if %>
                    <% end_loop %>
                <% end_with %>
            </ul>
        </div>
        <div class="silvershop-sidecart__foot">
            <p class="silvershop-sidecart__subtotal"><span><%t SilverShop\Model\Order.SubTotal "Sub-total" %></span><span data-minicart-subtotal>$Cart.SubTotal.Nice</span></p>
            <p class="silvershop-sidecart__note"><%t SilverShop\Storefront.SideCartNote "Shipping and discount codes are applied at checkout. Prices include VAT." %></p>
            <% if $CheckoutLink %><a class="btn btn--lg btn--block silvershop-sidecart__checkout-link" href="$CheckoutLink"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg> <%t SilverShop\Cart\ShoppingCart.Checkout "Checkout" %></a><% end_if %>
            <a class="btn btn--secondary btn--block" href="$CartLink"><%t SilverShop\Storefront.ViewCart "View cart" %></a>
            <p class="silvershop-sidecart__continue"><button type="button" data-minicart-close><%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue shopping" %></button></p>
            <div class="silvershop-sidecart__trust">
                <span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg> <%t SilverShop\Storefront.SecureCheckout "Secure checkout" %></span>
                <span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-refresh"/></svg> <%t SilverShop\Storefront.ReturnsShort "30-day returns" %></span>
            </div>
        </div>
    <% else %>
        <div class="silvershop-sidecart__body">
            <div class="silvershop-sidecart__empty">
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg>
                <p><%t SilverShop\Cart\ShoppingCart.NoItems "There are no items in your cart." %></p>
                <% if $StorefrontShopLink %><a class="btn" href="$StorefrontShopLink"><%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue shopping" %></a><% end_if %>
            </div>
        </div>
    <% end_if %>
</aside>
<div class="drawer-backdrop" data-minicart-backdrop></div>
