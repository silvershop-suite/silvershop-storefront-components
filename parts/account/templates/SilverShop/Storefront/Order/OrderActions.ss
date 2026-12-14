<%-- At the end of the order: withdrawing (silvershop-suite/withdrawal) and other blocks, then cancelling when the shop
     allows that now. Scope: $SilverShopOrder. --%>
<% include SilverShop/Storefront/Order/OrderPlace Place='order-actions' %>
<% if $CancelForm %><div class="silvershop-order-cancel">$CancelForm</div><% end_if %>
