<%-- The colours the product is made of (silvershop-suite/colors); colours to choose from are in the form. Scope: the product
     page. --%>
<% if $SilverShopProductColours %>
    <dl class="silvershop-product-colours">
        <dt class="silvershop-product-colours__title"><% if $SilverShopProductColours.Count == 1 %><%t SilverShop\Storefront.ProductColour "Colour" %><% else %><%t SilverShop\Storefront.Colours "Colours" %><% end_if %></dt>
        <% loop $SilverShopProductColours %><dd class="silvershop-product-colours__item"><% if $Swatch %><% include SilverShop/Storefront/Swatch Colour=$Swatch %><% end_if %>$Name</dd><% end_loop %>
    </dl>
<% end_if %>
