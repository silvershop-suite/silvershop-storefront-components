<%-- ==========================================================================
     Cart page (SilverShop\Page\CartPage). Line items on the left, a sticky order
     summary on the right, an empty-cart state, and a guarded cross-sell strip.

     Accessors are core's: $Cart (ViewableCartExtension → the Order), its $Items
     (OrderItem: $TableTitle/$SubTitle/$Image/$Link/$UnitPrice/$Total/$Quantity +
     the $addLink / $removeLink / $removeAllLink / $setQuantityLink cart actions)
     and $Modifiers (shipping/tax/discount lines). Qty ± and remove are plain
     links to those core actions, so the page works with no JS; cart.js enhances
     them (and the add-to-cart flow) with AJAX + the mini-cart drawer.
     Per work/storefront-design/shop-cart.html.
     ========================================================================== --%>
<div class="container silvershop-cart-page">

    <nav class="breadcrumb" aria-label="<%t SilverShop\Storefront.Breadcrumb "Breadcrumb" %>">
        <ol>
            <li><a href="$BaseHref"><%t SilverShop\Storefront.Home "Home" %></a></li>
            <li><span aria-current="page">$Title</span></li>
        </ol>
    </nav>

    <div class="cart-head">
        <h1 class="silvershop-cart-page__title">
            $Title
            <% if $Cart %><span><% with $Cart %><% if $Items.Plural %><%t SilverShop\Storefront.CartItemsPlural "{count} items" count=$Items.Quantity %><% else %><%t SilverShop\Storefront.CartItemsSingular "1 item" %><% end_if %><% end_with %></span><% end_if %>
        </h1>
        <% if $ContinueLink %>
            <a class="silvershop-cart-page__continue" href="$ContinueLink"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue Shopping" %></a>
        <% end_if %>
    </div>

    <% if $Content %><div class="silvershop-cart-page__content">$Content</div><% end_if %>

    <% if $CartMessage %>
        <p class="notice silvershop-message silvershop-message--$CartMessageType" role="status">$CartMessage</p>
    <% end_if %>

    <% if $Cart %>
        <%-- Pickup-only banner (silvershop/shippability): lists cart items that can't be shipped. --%>
        <% if $ModuleExists('silvershop-suite/shippability') %><% with $Cart %><% include SilverShop/Shippability/Includes/CartPickupOnlyBanner %><% end_with %><% end_if %>
        <div class="cart-layout">
            <div class="cart-layout__main">
                <table class="silvershop-cart">
                    <thead class="silvershop-cart__head">
                        <tr class="silvershop-cart__head-row">
                            <th class="silvershop-cart__head-cell silvershop-cart__head-cell--image" scope="col"><span class="visually-hidden"><%t SilverShop\Storefront.Image "Image" %></span></th>
                            <th class="silvershop-cart__head-cell silvershop-cart__head-cell--product" scope="col"><%t SilverShop\Page\Product.SINGULARNAME "Product" %></th>
                            <th class="silvershop-cart__head-cell silvershop-cart__head-cell--unit-price" scope="col"><%t SilverShop\Model\Order.UnitPrice "Unit Price" %></th>
                            <th class="silvershop-cart__head-cell silvershop-cart__head-cell--quantity" scope="col"><%t SilverShop\Model\Order.Quantity "Quantity" %></th>
                            <th class="silvershop-cart__head-cell silvershop-cart__head-cell--total" scope="col"><%t SilverShop\Model\Order.Total "Total" %></th>
                            <th class="silvershop-cart__head-cell silvershop-cart__head-cell--remove" scope="col"><span class="visually-hidden"><%t SilverShop\Generic.Remove "Remove" %></span></th>
                        </tr>
                    </thead>
                    <tbody class="silvershop-cart__body">
                        <% with $Cart %>
                            <% loop $Items %>
                                <% if $ShowInTable %>
                                    <tr class="silvershop-cart__row silvershop-cart__row--item $EvenOdd $FirstLast" data-cart-line>
                                        <td class="silvershop-cart__cell silvershop-cart__cell--image">
                                            <div class="silvershop-cart__image">
                                                <a class="silvershop-cart__image-link" href="$Link" tabindex="-1" aria-hidden="true">
                                                    <% if $Image %>
                                                        <img src="$Image.Fill(160,160).URL" alt="" loading="lazy" width="80" height="80">
                                                    <% else %>
                                                        <span class="media media--1" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span>
                                                    <% end_if %>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="silvershop-cart__cell silvershop-cart__cell--product">
                                            <h3 class="silvershop-cart__product-title">
                                                <% if $Link %><a class="silvershop-cart__product-link" href="$Link">$TableTitle</a><% else %>$TableTitle<% end_if %>
                                            </h3>
                                            <% if $SubTitle %><p class="silvershop-cart__subtitle">$SubTitle</p><% end_if %>
                                            <% if $ModuleExists('silvershop-suite/personalisation') %><% include SilverShop/Personalisation/Includes/PersonalisationLineSummary %><% end_if %>
                                        </td>
                                        <td class="silvershop-cart__cell silvershop-cart__cell--unit-price">$UnitPrice.Nice</td>
                                        <td class="silvershop-cart__cell silvershop-cart__cell--quantity">
                                            <% if $IsDecimalLine %>
                                                <%-- Decimal "sold by measure" line (silvershop-suite/decimal-quantity): a fractional
                                                     input + unit posting quantitydecimal to the module's set action, instead of the
                                                     whole-unit ± stepper (which can't express 2.3 m²). No JS required. --%>
                                                <form class="silvershop-cart__qty silvershop-cart__qty--decimal js-decimal-qty" method="post" action="$DecimalSetLink" role="group" aria-label="<%t SilverShop\Storefront.QuantityFor "Quantity for {title}" title=$TableTitle %>">
                                                    <input class="silvershop-cart__qty-input" type="number" name="quantitydecimal" value="$Quantity" min="$DecimalQuantityMin" step="$DecimalQuantityStep"<% if $DecimalQuantityMax %> max="$DecimalQuantityMax"<% end_if %> inputmode="decimal" aria-label="<%t SilverShop\Model\Order.Quantity "Quantity" %>" data-cart-qty-decimal data-decimal-set-url="$DecimalSetLink">
                                                    <% if $DecimalQuantityUnit %><span class="silvershop-cart__qty-unit">$DecimalQuantityUnit</span><% end_if %>
                                                    <button class="silvershop-cart__qty-update btn btn--secondary btn--sm" type="submit"><%t SilverShop\Storefront.Update "Update" %></button>
                                                </form>
                                            <% else %>
                                                <div class="silvershop-cart__qty" role="group" aria-label="<%t SilverShop\Storefront.QuantityFor "Quantity for {title}" title=$TableTitle %>" data-cart-qty data-set-quantity-url="$setQuantityLink">
                                                    <a class="silvershop-cart__qty-btn silvershop-cart__qty-btn--dec" href="$removeLink" data-cart-qty-dec aria-label="<%t SilverShop\Cart\ShoppingCart.DecreaseQuantity "Decrease quantity" %>"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-minus"/></svg></a>
                                                    <input class="silvershop-cart__qty-input" type="number" value="$Quantity" min="1" step="1" inputmode="numeric" aria-label="<%t SilverShop\Model\Order.Quantity "Quantity" %>" data-cart-qty-input>
                                                    <a class="silvershop-cart__qty-btn silvershop-cart__qty-btn--inc" href="$addLink" data-cart-qty-inc aria-label="<%t SilverShop\Cart\ShoppingCart.IncreaseQuantity "Increase quantity" %>"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-plus"/></svg></a>
                                                </div>
                                            <% end_if %>
                                        </td>
                                        <td class="silvershop-cart__cell silvershop-cart__cell--total">$Total.Nice</td>
                                        <td class="silvershop-cart__cell silvershop-cart__cell--remove">
                                            <a class="silvershop-cart__remove-btn" href="$removeAllLink" data-cart-remove aria-label="<%t SilverShop\Cart\ShoppingCart.RemoveTitle "Remove &quot;{Title}&quot; from your cart." Title=$TableTitle %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-trash"/></svg> <%t SilverShop\Generic.Remove "Remove" %></a>
                                        </td>
                                    </tr>
                                <% end_if %>
                            <% end_loop %>
                        <% end_with %>
                    </tbody>
                </table>

                <div class="cart-note">
                    <span><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-clock"/></svg> <%t SilverShop\Storefront.CartNotReserved "Items in your cart are not reserved until you check out." %></span>
                </div>
            </div>

            <aside class="cart-layout__aside" aria-labelledby="summary-title">
                <div class="order-summary order-summary--card">
                    <div class="order-summary__head"><h2 class="order-summary__title" id="summary-title"><%t SilverShop\Storefront.OrderSummary "Order summary" %></h2></div>

                    <% if $StorefrontHasDiscounts %>
                        <form class="discount" action="$Link" method="get">
                            <label class="field__label" for="cart-code"><%t SilverShop\Storefront.DiscountCode "Discount code or gift card" %></label>
                            <div class="input-group">
                                <input class="input" id="cart-code" type="text" name="Coupon" placeholder="<%t SilverShop\Storefront.EnterCode "Enter code" %>" autocomplete="off">
                                <button class="btn btn--secondary" type="submit"><%t SilverShop\Storefront.Apply "Apply" %></button>
                            </div>
                            <% if $StorefrontCouponError %>
                                <p class="checkout-alert checkout-alert--error" role="alert">
                                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-alert"/></svg>
                                    <span>$StorefrontCouponError</span>
                                </p>
                            <% end_if %>
                            <% loop $StorefrontAppliedCoupons %>
                                <div class="discount__applied">
                                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-tag"/></svg>
                                    <strong>$Code</strong>
                                    <% if $RemoveLink %><a href="$RemoveLink" aria-label="<%t SilverShop\Storefront.RemoveCoupon "Remove coupon {code}" code=$Code %>"><%t SilverShop\Generic.Remove "Remove" %></a><% end_if %>
                                </div>
                            <% end_loop %>
                        </form>
                    <% end_if %>

                    <dl class="totals">
                        <div class="totals__row"><dt><%t SilverShop\Model\Order.SubTotal "Sub-total" %></dt><dd>$Cart.SubTotal.Nice</dd></div>
                        <% with $Cart %>
                            <% loop $Modifiers %>
                                <% if $ShowInTable %>
                                    <div class="totals__row $Classes"><dt>$TableTitle</dt><dd>$TableValue.Nice</dd></div>
                                <% end_if %>
                            <% end_loop %>
                        <% end_with %>
                        <div class="totals__row totals__row--total"><dt><%t SilverShop\Model\Order.Total "Total" %></dt><dd>$Cart.Total.Nice<small>$Cart.Currency &middot; <%t SilverShop\Storefront.VatIncluded "VAT included" %></small></dd></div>
                    </dl>

                    <% if $StorefrontCartSavings %>
                        <div><span class="savings"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-tag"/></svg> <%t SilverShop\Storefront.YouSave "You save {amount} on this order" amount=$StorefrontCartSavings.Nice %></span></div>
                    <% end_if %>

                    <div class="order-summary__cta">
                        <% if $CheckoutLink %>
                            <a class="btn btn--lg btn--block" href="$CheckoutLink"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg> <%t SilverShop\Cart\ShoppingCart.ProceedToCheckout "Proceed to Checkout" %></a>
                        <% end_if %>
                        <span class="order-summary__secure"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg> <%t SilverShop\Storefront.SecureCheckoutNote "Secure checkout &middot; encrypted end to end" %></span>
                    </div>
                </div>

                <div class="trust" aria-label="<%t SilverShop\Storefront.Guarantees "Shopping guarantees" %>">
                    <div class="trust__item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-refresh"/></svg> <%t SilverShop\Storefront.ReturnsFree "30-day free returns" %></div>
                    <div class="trust__item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-shield"/></svg> <%t SilverShop\Storefront.Warranty "Repair-first warranty" %></div>
                    <div class="trust__item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"/></svg> <%t SilverShop\Storefront.FastShipping "Fast, tracked shipping" %></div>
                    <div class="trust__item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg> <%t SilverShop\Storefront.TrustedPayments "Trusted payment methods" %></div>
                </div>
            </aside>
        </div>

        <%-- Cross-sell strip (silvershop/related-products). $CrossSells is only
             present when that module is installed; reuses the theme ProductCard. --%>
        <% if $Cart.CrossSells %>
            <section class="shop-crosssells" aria-labelledby="crosssell-title">
                <div class="block__head">
                    <div><span class="eyebrow"><%t SilverShop\Storefront.GoesWell "Goes well with your cart" %></span><h2 id="crosssell-title"><%t SilverShop\Storefront.YouMightLike "You might also like" %></h2></div>
                    <% if $StorefrontShopLink %><a class="block__link" href="$StorefrontShopLink"><%t SilverShop\Storefront.BrowseAll "Browse all" %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"/></svg></a><% end_if %>
                </div>
                <ul class="product-grid">
                    <% loop $Cart.CrossSells(4) %>
                        <% include SilverShop/Storefront/Includes/ProductCard %>
                    <% end_loop %>
                </ul>
            </section>
        <% end_if %>

    <% else %>
        <div class="cart-empty">
            <span class="cart-empty__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-cart"/></svg></span>
            <h2><%t SilverShop\Storefront.CartEmptyTitle "Your cart is empty" %></h2>
            <p><%t SilverShop\Storefront.CartEmptyText "Nothing here yet. Start with the pieces people keep coming back for." %></p>
            <div class="cart-empty__actions">
                <% if $StorefrontShopLink %><a class="btn" href="$StorefrontShopLink"><%t SilverShop\Storefront.StartShopping "Start shopping" %></a><% end_if %>
            </div>
        </div>
    <% end_if %>

</div>
