<%-- Core's page of one order for a guest (checkout/order/ID): only the browser that placed the order may see it. The same
     order page as in the account. --%>
<div class="silvershop-ui silvershop-order-guest $SilverShopContainerClass" data-silvershop-checkout>
    <% if $SilverShopOrder %><% with $SilverShopOrder %><% include SilverShop/Storefront/Order/OrderPageBody %><% end_with %><% end_if %>
</div>
