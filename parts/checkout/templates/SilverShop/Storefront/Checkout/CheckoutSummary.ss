<%-- The order next to the form: lines and totals, read-only. Folds in on small screens (a <details>, so also without
     script). Scope: the checkout page. --%>
<div class="silvershop-checkout-summary">
    <details class="silvershop-checkout-summary__details" open data-silvershop-checkout-summary>
        <summary class="silvershop-checkout-summary__toggle">
            <span class="silvershop-checkout-summary__title" id="silvershop-checkout-summary-title"><%t SilverShop\Storefront.OrderSummary "Order summary" %></span>
            <span class="silvershop-checkout-summary__count">$SilverShopCartCountLabel</span>
            <span class="silvershop-checkout-summary__total">$Cart.Total.Nice</span>
        </summary>
        <ul class="silvershop-checkout-lines" role="list">
            <% with $Cart %><% loop $Items %><% if $ShowInTable %>
                <li class="silvershop-checkout-line"><% include SilverShop/Storefront/Checkout/CheckoutLine %></li>
            <% end_if %><% end_loop %><% end_with %>
        </ul>
        <% include SilverShop/Storefront/Checkout/CheckoutTotals %>
        <% if $CartLink %><p class="silvershop-checkout-summary__edit"><a class="silvershop-ui-link" href="$CartLink"><%t SilverShop\Storefront.EditCart "Edit cart" %></a></p><% end_if %>
    </details>
    <% include SilverShop/Storefront/Checkout/CheckoutSummaryExtra %>
</div>
