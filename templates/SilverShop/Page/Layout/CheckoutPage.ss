<%-- silvershop/storefront — Checkout (single-page).

     Overrides silvershop/core's SilverShop/Page/Layout/CheckoutPage.ss. Renders the
     core $OrderForm (grouped into themed sections by StorefrontCheckoutExtension) in
     a two-column canvas: a sticky, editable order-summary rail + the form. All the
     commerce data comes from core ($Cart = the current Order); module fields appear
     inside $OrderForm when their module is installed (address-formats, vat-compliance,
     …) and simply don't when it isn't. --%>
<div class="silvershop-checkout page-checkout">

    <% if $Content %>
        <div class="silvershop-checkout__intro silvershop-typography container">$Content</div>
    <% end_if %>

    <% if $PaymentErrorMessage %>
        <div class="container">
            <p class="checkout-alert checkout-alert--error">
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-alert"/></svg>
                <span><%t SilverShop\Page\CheckoutPage.PaymentErrorMessage 'Received error from payment gateway:' %> $PaymentErrorMessage</span>
            </p>
        </div>
    <% end_if %>

    <% if $Cart %>
        <%-- mobile: collapsible summary bar (hidden ≥ 1024px via CSS) --%>
        <button class="summary-toggle" type="button" data-summary-toggle aria-expanded="false" aria-controls="checkout-summary">
            <span class="summary-toggle__label">
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg>
                <span data-summary-label><%t SilverShop\Storefront.ShowSummary 'Show order summary' %></span>
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg>
            </span>
            <span class="summary-toggle__total"><% with $Cart %>$Total.Nice<% end_with %></span>
        </button>

        <div class="silvershop-checkout__columns">
            <%-- sticky, editable order summary --%>
            <aside class="silvershop-checkout__column silvershop-checkout__column--summary checkout-summary" id="checkout-summary" aria-labelledby="summary-title">
                <div class="checkout-summary__inner order-summary">
                    <% with $Cart %>
                    <div class="order-summary__head">
                        <h2 class="order-summary__title" id="summary-title">
                            <%t SilverShop\Storefront.OrderSummary 'Order summary' %>
                            <span><% if $Up.StorefrontCartQuantity == 1 %><%t SilverShop\Storefront.CartItemsSingular "1 item" %><% else %><%t SilverShop\Storefront.CartItemsPlural "{count} items" count=$Up.StorefrontCartQuantity %><% end_if %></span>
                        </h2>
                        <% if $Up.StorefrontCartLink %><a class="order-summary__edit" href="$Up.StorefrontCartLink"><%t SilverShop\Storefront.EditCart 'Edit cart' %></a><% end_if %>
                    </div>

                    <ul class="order-summary__items">
                        <% loop $Items %>
                            <li class="line">
                                <div class="line__media">
                                    <span class="media">
                                        <% if $Image %>
                                            <img src="$Image.ScaleWidth(120).URL" alt="$TableTitle.ATT" loading="lazy" width="60" height="60">
                                        <% else %>
                                            <svg class="media__art" aria-hidden="true" focusable="false"><use href="#p-box"/></svg>
                                        <% end_if %>
                                    </span>
                                    <span class="line__qty-badge" aria-hidden="true">$Quantity</span>
                                </div>
                                <div class="line__body">
                                    <p class="line__title"><% if $Link %><a href="$Link">$TableTitle</a><% else %>$TableTitle<% end_if %></p>
                                    <% if $SubTitle %><p class="line__variant">$SubTitle</p><% end_if %>
                                    <% if $ModuleExists('silvershop-suite/personalisation') %><% include SilverShop/Personalisation/Includes/PersonalisationLineSummary %><% end_if %>
                                </div>
                                <p class="line__price">$Total.Nice</p>
                            </li>
                        <% end_loop %>
                    </ul>

                    <dl class="totals">
                        <div class="totals__row"><dt><%t SilverShop\Model\Order.SubTotal 'Sub-total' %></dt><dd>$SubTotal.Nice</dd></div>
                        <% loop $Modifiers %>
                            <% if $ShowInTable %>
                                <div class="totals__row totals__row--modifier $Classes"><dt>$TableTitle</dt><dd>$TableValue.Nice</dd></div>
                            <% end_if %>
                        <% end_loop %>
                        <div class="totals__row totals__row--total">
                            <dt><%t SilverShop\Model\Order.Total 'Total' %></dt>
                            <dd>$Total.Nice<small>$Currency&nbsp;·&nbsp;<%t SilverShop\Storefront.VatIncluded 'VAT included' %></small></dd>
                        </div>
                    </dl>
                    <% end_with %>

                    <div class="checkout-summary__trust">
                        <span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg> <%t SilverShop\Storefront.TrustEncrypted 'Encrypted payment' %></span>
                        <span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-refresh"/></svg> <%t SilverShop\Storefront.TrustReturns '30-day returns' %></span>
                        <span><svg class="icon icon--fill" aria-hidden="true" focusable="false"><use href="#i-star"/></svg> <%t SilverShop\Storefront.TrustRating 'Trusted store' %></span>
                    </div>
                </div>
            </aside>

            <%-- the form ($OrderForm, sectioned by StorefrontCheckoutExtension) --%>
            <div class="silvershop-checkout__column silvershop-checkout__column--form">
                <p class="checkout-secure">
                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg>
                    <span><%t SilverShop\Storefront.SecureCheckout 'Secure checkout — all details are encrypted' %></span>
                </p>

                <%-- Explains the red asterisk to sighted customers; screen readers get "required" from each field itself. --%>
                <p class="form-legend" aria-hidden="true"><span class="req">*</span> <%t SilverShop\Storefront.RequiredLegend 'indicates a required field' %></p>

                <div class="silvershop-checkout__form">
                    $OrderForm
                </div>

                <div class="checkout-pay__trust trust" aria-label="<%t SilverShop\Storefront.Guarantees 'Guarantees' %>">
                    <div class="trust__item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-shield"/></svg> <%t SilverShop\Storefront.TrustSsl 'Secure SSL · PCI DSS' %></div>
                    <div class="trust__item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-refresh"/></svg> <%t SilverShop\Storefront.TrustReturns '30-day returns' %></div>
                    <div class="trust__item"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"/></svg> <%t SilverShop\Storefront.TrustShipping 'Tracked shipping' %></div>
                    <div class="trust__item"><svg class="icon icon--fill" aria-hidden="true" focusable="false"><use href="#i-star"/></svg> <%t SilverShop\Storefront.TrustRating 'Trusted store' %></div>
                </div>
            </div>
        </div>

        <%-- mobile: sticky pay bar (hidden ≥ 1024px via CSS). Submits the OrderForm through its real HTML id (e.g. PaymentForm_OrderForm). --%>
        <div class="stickybar stickybar--checkout">
            <p class="stickybar__total"><%t SilverShop\Storefront.TotalInclVat 'Total incl. VAT' %><strong><% with $Cart %>$Total.Nice<% end_with %></strong></p>
            <button class="btn" type="submit" form="$OrderForm.FormName"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-lock"/></svg> <%t SilverShop\Storefront.PayNow 'Pay now' %></button>
        </div>
    <% else %>
        <div class="container">
            <div class="cart-empty">
                <span class="cart-empty__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg></span>
                <h2><%t SilverShop\Cart\ShoppingCart.NoItems 'There are no items in your cart.' %></h2>
                <% if $StorefrontShopLink %><div class="cart-empty__actions"><a class="btn" href="$StorefrontShopLink"><%t SilverShop\Storefront.ContinueShopping 'Continue shopping' %></a></div><% end_if %>
            </div>
        </div>
    <% end_if %>
</div>
