<%-- One placed order, for the customer in the account and for a guest: where it stands, what can be done now (pay, pick
     up, follow the parcel), the lines, the details, the modules' sections, withdrawing and cancelling, and how to reach
     the shop. Scope: $SilverShopOrder (the account: $SilverShopAccount.Order). --%>
<article class="silvershop-order-page silvershop-order-page--$State" aria-labelledby="silvershop-order-title">
    <% if $OrdersLink %><p class="silvershop-order-page__back"><a class="silvershop-ui-link" href="$OrdersLink"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <%t SilverShop\Storefront.BackToOrders "All orders" %></a></p><% end_if %>
    <% include SilverShop/Storefront/Order/OrderHead %>
    <% include SilverShop/Storefront/Account/AccountMessage %>
    <% include SilverShop/Storefront/Order/OrderPlace Place='order-top' %>
    <% if $PayForm %>
        <% include SilverShop/Storefront/Order/OrderPay %>
    <% else_if $NeedsContactToPay %>
        <p class="silvershop-ui-message silvershop-order-page__contact-to-pay"><%t SilverShop\Storefront.ConfirmationContact "Contact us to pay for your order, and mention the order number." %></p>
    <% end_if %>
    <section class="silvershop-order-page__order" aria-labelledby="silvershop-order-lines-title">
        <% include SilverShop/Storefront/Order/OrderLines %>
    </section>
    <% if $Rows %><% include SilverShop/Storefront/Order/OrderDetails %><% end_if %>
    <% include SilverShop/Storefront/Order/OrderPlace Place='order-sections' %>
    <% include SilverShop/Storefront/Order/OrderActions %>
    <% if $Contact %><% include SilverShop/Storefront/Order/OrderContact %><% end_if %>
</article>
