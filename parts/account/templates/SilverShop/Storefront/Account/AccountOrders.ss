<%-- The first page: the page's own text, then the orders, newest first, ten to a page. Scope: $SilverShopAccount. --%>
<% if $PageContent %><div class="silvershop-account__content">$PageContent</div><% end_if %>
<% include SilverShop/Storefront/Account/AccountPlace Place='above-orders' %>
<section class="silvershop-account-orders" aria-labelledby="silvershop-account-orders-title">
    <h2 class="silvershop-account__subtitle" id="silvershop-account-orders-title"><%t SilverShop\Storefront.AccountOrders "Orders" %></h2>
    <% if $HasOrders %>
        <ol class="silvershop-account-orders__list" role="list">
            <% loop $Orders %><li class="silvershop-account-order"><% include SilverShop/Storefront/Account/AccountOrder %></li><% end_loop %>
        </ol>
        <% include SilverShop/Storefront/Account/AccountPagination %>
    <% else %>
        <p class="silvershop-account-orders__empty"><%t SilverShop\Storefront.AccountNoOrders "No orders yet." %></p>
        <p><a class="silvershop-ui-button silvershop-ui-button--primary" href="$ShopLink"><%t SilverShop\Storefront.AccountToShop "To the shop" %></a></p>
    <% end_if %>
</section>
<% include SilverShop/Storefront/Account/AccountPlace Place='below-orders' %>
