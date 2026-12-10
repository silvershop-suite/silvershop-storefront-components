<%-- The product code (of the chosen variation, with the script) and the model. Scope: the product page. --%>
<% if $SilverShopProduct.Code || $Model %>
    <dl class="silvershop-product-code">
        <% if $SilverShopProduct.Code %><div class="silvershop-product-code__row"><dt><%t SilverShop\Storefront.Sku "SKU" %></dt><dd data-silvershop-product-code>$SilverShopProduct.Code</dd></div><% end_if %>
        <% if $Model %><div class="silvershop-product-code__row"><dt><%t SilverShop\Page\Product.Model "Model" %></dt><dd>$Model</dd></div><% end_if %>
    </dl>
<% end_if %>
