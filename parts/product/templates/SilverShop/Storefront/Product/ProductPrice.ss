<%-- The price. With different prices per variation there are two: "From", and the exact one that the script shows after the
     choice. Scope: the product page. --%>
<% if $SilverShopProduct.HasPrice %>
    <div class="silvershop-product-price">
        <div data-silvershop-product-price="from"><% include SilverShop/Storefront/Price Price=$SilverShopProduct.Price, IsFrom=$SilverShopProduct.IsFrom %></div>
        <% if $SilverShopProduct.IsFrom %><div data-silvershop-product-price="exact" hidden><% include SilverShop/Storefront/Price Price=$SilverShopProduct.Price %></div><% end_if %>
        <% if $SilverShopCartPart.TaxNote == 'included' %><p class="silvershop-product-price__note"><%t SilverShop\Storefront.VatIncluded "VAT included" %></p>
        <% else_if $SilverShopCartPart.TaxNote == 'excluded' %><p class="silvershop-product-price__note"><%t SilverShop\Storefront.VatExcluded "VAT excluded" %></p><% end_if %>
    </div>
<% end_if %>
