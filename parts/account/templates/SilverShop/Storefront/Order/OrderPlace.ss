<%-- The blocks of modules and the site in one place of the order's page (AccountPart.blocks). Scope: $SilverShopOrder,
     with $Place. --%>
<% if $Blocks($Place) %>
    <div class="silvershop-order-place silvershop-order-place--$Place"><% loop $Blocks($Place) %>$HTML<% end_loop %></div>
<% end_if %>
