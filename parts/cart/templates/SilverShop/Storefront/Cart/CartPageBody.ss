<%-- Everything inside the cart page; the script replaces this as a whole after a change. Scope: the cart page. --%>
<% include SilverShop/Storefront/Cart/CartHead %>
<p class="silvershop-ui-message silvershop-ui-message--bad" role="alert" data-silvershop-cart-error hidden></p>
<% if $CartMessage %><p class="silvershop-ui-message silvershop-ui-message--$CartMessageType.ATT" role="status">$CartMessage</p><% end_if %>
<% if $Cart %>
    <% include SilverShop/Storefront/Cart/CartNotices %>
    <div class="silvershop-cart-page__layout">
        <div class="silvershop-cart-page__main">
            $CartForm
            <% with $Cart %><% loop $Items %><% if $IsDecimalLine %><form id="silvershop-decimal-$ID" method="post" action="$SilverShopMeasureLink"></form><% end_if %><% end_loop %><% end_with %>
        </div>
        <aside class="silvershop-cart-page__aside" aria-labelledby="silvershop-cart-summary-title">
            <% include SilverShop/Storefront/Cart/CartSummary %>
        </aside>
    </div>
    <% include SilverShop/Storefront/Cart/CartCrossSells %>
<% else %>
    <% include SilverShop/Storefront/Cart/CartEmpty %>
<% end_if %>
