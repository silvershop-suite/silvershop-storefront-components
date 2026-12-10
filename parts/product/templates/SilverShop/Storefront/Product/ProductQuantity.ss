<%-- The quantity, with plus and minus for who has the script. Scope: core's Quantity field (a number, or a list when the form
     has a maximum). --%>
<div class="silvershop-product-quantity">
    <% if $Type == 'numeric text' %>
        <div class="silvershop-ui-quantity" role="group" aria-label="<%t SilverShop\Storefront.ProductQuantity "Quantity" %>">
            <% if $SilverShopProductPart.JS %><button class="silvershop-ui-quantity__step" type="button" aria-label="<%t SilverShop\Storefront.QtyDecrease "Decrease quantity" %>" data-silvershop-product-step="-1"><% include SilverShop/Storefront/Icon Name='minus' %></button><% end_if %>
            <input class="silvershop-ui-quantity__input" aria-label="<%t SilverShop\Storefront.ProductQuantity "Quantity" %>" $getAttributesHTML('class')>
            <% if $SilverShopProductPart.JS %><button class="silvershop-ui-quantity__step" type="button" aria-label="<%t SilverShop\Storefront.QtyIncrease "Increase quantity" %>" data-silvershop-product-step="1"><% include SilverShop/Storefront/Icon Name='plus' %></button><% end_if %>
        </div>
    <% else %>
        <div class="silvershop-ui-fields">$FieldHolder</div>
    <% end_if %>
</div>
