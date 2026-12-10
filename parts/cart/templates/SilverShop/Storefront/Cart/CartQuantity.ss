<%-- Quantity of one line. The minus and plus are real links, so they work without a script; a typed quantity is sent
     with the cart form (or, for a product sold by measure, with its own form). An amount by measure is text: a number field
     shows it in the notation of the browser, not of the shop. Scope: an order item. --%>
<% if $IsDecimalLine %>
    <div class="silvershop-ui-quantity" role="group" aria-label="<%t SilverShop\Storefront.QuantityFor "Quantity for {title}" title=$TableTitle %>">
        <input class="silvershop-ui-quantity__input" type="text" name="quantitydecimal" value="$SilverShopQuantity" inputmode="decimal" autocomplete="off" aria-label="<%t SilverShop\Model\Order.Quantity "Quantity" %>"<% if $InForm %> form="silvershop-decimal-$ID"<% end_if %> data-silvershop-cart-quantity="$SilverShopMeasureLink" data-silvershop-cart-parameter="quantitydecimal" data-silvershop-cart-key="quantity-$ID">
        <% if $DecimalQuantityUnit %><span class="silvershop-ui-quantity__unit">$DecimalQuantityUnit</span><% end_if %>
    </div>
    <% if $InForm %><button class="silvershop-ui-button" type="submit" form="silvershop-decimal-$ID" data-silvershop-cart-update><%t SilverShop\Storefront.Update "Update" %></button><% end_if %>
<% else %>
    <div class="silvershop-ui-quantity" role="group" aria-label="<%t SilverShop\Storefront.QuantityFor "Quantity for {title}" title=$TableTitle %>">
        <% if $Quantity > 1 %><a class="silvershop-ui-quantity__step" href="$removeLink" data-silvershop-cart-step="-1" data-silvershop-cart-key="less-$ID" aria-label="<%t SilverShop\Cart\ShoppingCart.DecreaseQuantity "Decrease quantity" %>"><% include SilverShop/Storefront/Icon Name='minus' %></a><% else %><span class="silvershop-ui-quantity__step" aria-hidden="true"><% include SilverShop/Storefront/Icon Name='minus' %></span><% end_if %>
        <input class="silvershop-ui-quantity__input" type="number"<% if $InForm %> name="Items[$ID][Quantity]"<% end_if %> value="$Quantity" min="1" step="1" inputmode="numeric" aria-label="<%t SilverShop\Model\Order.Quantity "Quantity" %>" data-silvershop-cart-quantity="$setQuantityLink" data-silvershop-cart-parameter="quantity" data-silvershop-cart-key="quantity-$ID">
        <a class="silvershop-ui-quantity__step" href="$addLink" data-silvershop-cart-step="1" data-silvershop-cart-key="more-$ID" aria-label="<%t SilverShop\Cart\ShoppingCart.IncreaseQuantity "Increase quantity" %>"><% include SilverShop/Storefront/Icon Name='plus' %></a>
    </div>
<% end_if %>
