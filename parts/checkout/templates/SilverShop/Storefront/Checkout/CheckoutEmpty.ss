<%-- Nothing to check out. Scope: the checkout page. --%>
<div class="silvershop-cart-empty silvershop-checkout-empty">
    <% include SilverShop/Storefront/Icon Name='cart' %>
    <p><%t SilverShop\Storefront.CartEmptyTitle "Your cart is empty" %></p>
    <% if $ContinueLink %><a class="silvershop-ui-button silvershop-ui-button--primary" href="$ContinueLink"><%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue Shopping" %></a><% end_if %>
</div>
