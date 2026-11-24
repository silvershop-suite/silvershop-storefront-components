<%-- Inside the side cart; the script puts this in a <dialog>. Scope: any page. --%>
<div class="silvershop-cart-panel__head">
    <h2 class="silvershop-cart-panel__title" id="silvershop-cart-panel-title" tabindex="-1" data-silvershop-cart-heading>
        <%t SilverShop\Storefront.YourCart "Your cart" %>
        <% if $Cart %><span class="silvershop-cart-panel__count"><% with $Cart.Items %><% if $Quantity == 1 %><%t SilverShop\Storefront.CartItemsSingular "1 item" %><% else %><%t SilverShop\Storefront.CartItemsPlural "{count} items" count=$Quantity %><% end_if %><% end_with %></span><% end_if %>
    </h2>
    <button class="silvershop-ui-button silvershop-ui-button--icon" type="button" data-silvershop-cart-close data-silvershop-cart-key="close" aria-label="<%t SilverShop\Storefront.CloseCart "Close cart" %>"><% include SilverShop/Storefront/Icon Name='close' %></button>
</div>
<div class="silvershop-cart-panel__body">
    <p class="silvershop-ui-message silvershop-ui-message--good" data-silvershop-cart-added hidden></p>
    <p class="silvershop-ui-message silvershop-ui-message--bad" role="alert" data-silvershop-cart-error hidden></p>
    <% if $Cart %>
        <ul class="silvershop-cart-lines silvershop-cart-lines--compact">
            <% with $Cart %><% loop $Items %><% if $ShowInTable %>
                <li class="silvershop-cart-line" data-silvershop-cart-line><% include SilverShop/Storefront/Cart/CartLine %></li>
            <% end_if %><% end_loop %><% end_with %>
        </ul>
    <% else %>
        <div class="silvershop-cart-empty silvershop-cart-empty--plain">
            <% include SilverShop/Storefront/Icon Name='cart' %>
            <p><%t SilverShop\Storefront.CartEmptyTitle "Your cart is empty" %></p>
        </div>
    <% end_if %>
</div>
<div class="silvershop-cart-panel__foot">
    <% if $Cart %>
        <p class="silvershop-cart-panel__subtotal"><span><%t SilverShop\Model\Order.SubTotal "Sub-total" %></span> <strong>$Cart.SubTotal.Nice</strong></p>
        <% if $CheckoutLink %><a class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block" href="$CheckoutLink"><%t SilverShop\Cart\ShoppingCart.ProceedToCheckout "Proceed to Checkout" %></a><% end_if %>
        <a class="silvershop-ui-button silvershop-ui-button--block" href="$CartLink"><%t SilverShop\Storefront.ViewCart "View cart" %></a>
    <% end_if %>
    <button class="silvershop-ui-link silvershop-cart-panel__continue" type="button" data-silvershop-cart-close><%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue Shopping" %></button>
</div>
