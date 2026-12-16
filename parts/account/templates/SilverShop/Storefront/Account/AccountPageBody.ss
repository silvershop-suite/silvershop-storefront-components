<%-- The account: the menu beside the page that was asked for (the dashboard with the orders, one order, addresses,
     profile and settings, a module's page). One include, so a site can place it in its own layout. $SilverShopAccount
     holds the account in words; the parts below have that as their scope. Scope: the account page. --%>
<% with $SilverShopAccount %>
<div class="silvershop-ui silvershop-account silvershop-account--$Section $SilverShopContainerClass" data-silvershop-account data-silvershop-checkout>
    <% include SilverShop/Storefront/Account/AccountMenu %>
    <div class="silvershop-account__main">
        <% if $Section == 'order' %>
            <% with $Order %><% include SilverShop/Storefront/Order/OrderPageBody %><% end_with %>
        <% else_if $Section == 'orders' %>
            <% include SilverShop/Storefront/Account/AccountMessage %>
            <% if $IsFirstPage %><% include SilverShop/Storefront/Account/AccountDashboard %><% end_if %>
            <% include SilverShop/Storefront/Account/AccountOrders %>
        <% else %>
            <section class="silvershop-account-section" aria-labelledby="silvershop-account-title">
                <div class="silvershop-account-section__head">
                    <div>
                        <% if $Eyebrow %><p class="silvershop-account__eyebrow">$Eyebrow</p><% end_if %>
                        <h1 class="silvershop-account__title" id="silvershop-account-title">$Title</h1>
                    </div>
                </div>
                <% include SilverShop/Storefront/Account/AccountMessage %>
                <% if $Section == 'addresses' %>
                    <% include SilverShop/Storefront/Account/AccountAddresses %>
                <% else_if $Section == 'profile' %>
                    <% include SilverShop/Storefront/Account/AccountProfile %>
                <% else_if $Section == 'module' %>
                    <div class="silvershop-account__module">$ModuleHTML</div>
                <% end_if %>
            </section>
        <% end_if %>
        <% include SilverShop/Storefront/Account/AccountExtra %>
    </div>
</div>
<% end_with %>
