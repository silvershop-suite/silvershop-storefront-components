<%-- Title, number of items and the way back to the shop. Scope: the cart page. --%>
<div class="silvershop-cart-page__head">
    <h1 class="silvershop-cart-page__title" tabindex="-1" data-silvershop-cart-heading>
        $Title
        <% if $Cart %><span class="silvershop-cart-page__count"><% with $Cart.Items %><% if $Quantity == 1 %><%t SilverShop\Storefront.CartItemsSingular "1 item" %><% else %><%t SilverShop\Storefront.CartItemsPlural "{count} items" count=$Quantity %><% end_if %><% end_with %></span><% end_if %>
    </h1>
    <% if $Cart && $ContinueLink %><a class="silvershop-ui-link" href="$ContinueLink"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue Shopping" %></a><% end_if %>
</div>
<% if $Content %><div class="silvershop-cart-page__content">$Content</div><% end_if %>
