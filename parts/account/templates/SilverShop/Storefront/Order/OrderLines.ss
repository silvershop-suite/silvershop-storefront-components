<%-- The order's lines and totals, as in the checkout. Scope: $SilverShopOrder. --%>
<div class="silvershop-checkout-summary silvershop-order-lines">
    <h2 class="silvershop-order-lines__head"><span class="silvershop-checkout-summary__title" id="silvershop-order-lines-title"><%t SilverShop\Storefront.OrderSummary "Order summary" %></span> <span class="silvershop-checkout-summary__count">$CountLabel</span></h2>
    <ul class="silvershop-checkout-lines" role="list">
        <% with $Order %><% loop $Items %><% if $ShowInTable %>
            <li class="silvershop-checkout-line"><% include SilverShop/Storefront/Checkout/CheckoutLine ShowUnitPrice=true %></li>
        <% end_if %><% end_loop %><% end_with %>
    </ul>
    <% include SilverShop/Storefront/Checkout/CheckoutTotals Cart=$Order %>
</div>
