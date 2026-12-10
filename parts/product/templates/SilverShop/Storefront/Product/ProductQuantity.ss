<%-- The quantity, with plus and minus for who has the script. Scope: core's Quantity field (a number, or a list when the form
     has a maximum), or the amount of a product sold by measure. --%>
<div class="silvershop-product-quantity<% if $Type == 'measure text' %> silvershop-product-quantity--measure<% end_if %>">
    <% if $Type == 'numeric text' || $Type == 'measure text' %>
        <div class="silvershop-ui-quantity" role="group" aria-label="<%t SilverShop\Storefront.ProductQuantity "Quantity" %>">
            <% if $SilverShopProductPart.JS %><button class="silvershop-ui-quantity__step" type="button" aria-label="<%t SilverShop\Storefront.QtyDecrease "Decrease quantity" %>" data-silvershop-product-step="-1"><% include SilverShop/Storefront/Icon Name='minus' %></button><% end_if %>
            <input class="silvershop-ui-quantity__input" aria-label="<%t SilverShop\Storefront.ProductQuantity "Quantity" %><% if $getAttribute('data-silvershop-product-unit') %> ($getAttribute('data-silvershop-product-unit'))<% end_if %>" $getAttributesHTML('class')>
            <% if $getAttribute('data-silvershop-product-unit') %><span class="silvershop-ui-quantity__unit" aria-hidden="true">$getAttribute('data-silvershop-product-unit')</span><% end_if %>
            <% if $SilverShopProductPart.JS %><button class="silvershop-ui-quantity__step" type="button" aria-label="<%t SilverShop\Storefront.QtyIncrease "Increase quantity" %>" data-silvershop-product-step="1"><% include SilverShop/Storefront/Icon Name='plus' %></button><% end_if %>
        </div>
    <% else %>
        <div class="silvershop-ui-fields">$FieldHolder</div>
    <% end_if %>
</div>
