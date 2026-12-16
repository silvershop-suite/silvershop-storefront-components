<%-- The order's number, where it stands in words and when it was ordered, with the way back and what modules put in the
     place `order-head` (the invoice as a PDF) beside it, above the order's progress. Scope: $SilverShopOrder. --%>
<header class="silvershop-order-head">
    <div class="silvershop-order-head__row">
        <div class="silvershop-order-head__name">
            <h1 class="silvershop-order-head__title" id="silvershop-order-title">$Title</h1>
            <span class="silvershop-account-state silvershop-account-state--$Tone">$StateText</span>
            <% if $Placed %><span class="silvershop-order-head__placed"><span class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.ConfirmationDate "Ordered on" %></span> $Placed</span><% end_if %>
        </div>
        <div class="silvershop-order-head__links">
            <% if $OrdersLink %><a class="silvershop-order-head__back" href="$OrdersLink"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <%t SilverShop\Storefront.BackToOrders "All orders" %></a><% end_if %>
            <% include SilverShop/Storefront/Order/OrderPlace Place='order-head' %>
        </div>
    </div>
    <% with $Progress %><% include SilverShop/Storefront/Account/AccountTimeline %><% end_with %>
</header>
