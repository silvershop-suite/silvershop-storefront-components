<%-- What the same products cost one by one, beside the price of the bundle. Text, not an old price. While that depends on what
     is chosen it isn't shown; the script fills it in with the choice. Scope: the product page. --%>
<% if $SilverShopProductBundle.HasSavings %><p class="silvershop-product-price__note" data-silvershop-product-separately<% if not $SilverShopProductBundle.Separately %> hidden<% end_if %>>$SilverShopProductBundle.Separately</p><% end_if %>
