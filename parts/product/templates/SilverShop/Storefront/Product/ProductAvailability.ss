<%-- In the place of the form when the product can't be bought: sold out, or not for sale online. Scope: the product page. --%>
<p class="silvershop-product-availability"><% if $SilverShopProduct.State == 'sold-out' %><%t SilverShop\Storefront.SoldOut "Sold out" %><% else %><%t SilverShop\Storefront.ProductNotForSale "Can't be ordered online" %><% end_if %></p>
