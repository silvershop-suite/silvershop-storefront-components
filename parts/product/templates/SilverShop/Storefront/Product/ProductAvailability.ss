<%-- In the place of the form when the product can't be bought: sold out, a course without
     a date to come, or not for sale online. Scope: the product page. --%>
<p class="silvershop-product-availability"><% if $SilverShopProduct.State == 'sold-out' %><%t SilverShop\Storefront.SoldOut "Sold out" %><% else_if $SilverShopProduct.HasNoDates %><%t SilverShop\Storefront.ProductNoDates "No dates planned at the moment" %><% else %><%t SilverShop\Storefront.ProductNotForSale "Can't be ordered online" %><% end_if %></p>
