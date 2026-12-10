<%-- The price. With different prices per variation, or for what has to be chosen in a bundle, there are two: "From", and the
     exact one that the script shows after the choice. The old price is only there when the shop shows it
     (CardPart.show_old_price). Scope: the product page. --%>
<% if $SilverShopProduct.HasPrice %>
    <div class="silvershop-product-price">
        <div data-silvershop-product-price="from"><% include SilverShop/Storefront/Price Price=$SilverShopProduct.Price, IsFrom=$SilverShopProduct.IsFrom, Unit=$SilverShopProduct.Unit %></div>
        <% if $SilverShopProduct.IsFrom %><div data-silvershop-product-price="exact" hidden><% include SilverShop/Storefront/Price Price=$SilverShopProduct.Price, Unit=$SilverShopProduct.Unit %></div><% end_if %>
        <% if $SilverShopProduct.HasOldPrices %><s class="silvershop-product-price__old" data-silvershop-product-old-price<% if not $SilverShopProduct.OldPrice %> hidden<% end_if %>><span class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.PriceOld "Old price:" %> </span><span data-silvershop-product-old-price-value>$SilverShopProduct.OldPrice.Nice</span></s><% end_if %>
        <% if $SilverShopCartPart.TaxNote == 'included' %><p class="silvershop-product-price__note"><%t SilverShop\Storefront.VatIncluded "VAT included" %></p>
        <% else_if $SilverShopCartPart.TaxNote == 'excluded' %><p class="silvershop-product-price__note"><%t SilverShop\Storefront.VatExcluded "VAT excluded" %></p><% end_if %>
    </div>
<% end_if %>
