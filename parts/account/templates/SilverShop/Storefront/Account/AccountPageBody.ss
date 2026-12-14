<%-- The account: the menu, and the page of it that was asked for (orders, one order, addresses, details, a module's page).
     One include, so a site can place it in its own layout. $SilverShopAccount holds the account in words; the parts
     below have that as their scope. Scope: the account page. --%>
<% with $SilverShopAccount %>
<div class="silvershop-ui silvershop-account silvershop-account--$Section $SilverShopContainerClass" data-silvershop-account data-silvershop-checkout>
    <% include SilverShop/Storefront/Account/AccountMenu %>
    <div class="silvershop-account__main">
        <% if $Section == 'order' %>
            <% with $Order %><% include SilverShop/Storefront/Order/OrderPageBody %><% end_with %>
        <% else %>
            <h1 class="silvershop-account__title">$Title</h1>
            <% include SilverShop/Storefront/Account/AccountMessage %>
            <% if $Section == 'addresses' %>
                <% include SilverShop/Storefront/Account/AccountAddresses %>
            <% else_if $Section == 'profile' %>
                <% include SilverShop/Storefront/Account/AccountProfile %>
            <% else_if $Section == 'module' %>
                <div class="silvershop-account__module">$ModuleHTML</div>
            <% else %>
                <% include SilverShop/Storefront/Account/AccountOrders %>
            <% end_if %>
        <% end_if %>
        <% include SilverShop/Storefront/Account/AccountExtra %>
    </div>
</div>
<% end_with %>
