<%-- One line in the order summary, read-only: photo, name, how many, total. Also on the page after ordering and in the
     account, there with the price of one (ShowUnitPrice=true); worded as in the order emails. Scope: an order item. --%>
<div class="silvershop-checkout-line__media">
    <% if $Image.exists %><img src="$Image.Fill(128,128).URL" alt="" width="64" height="64" loading="lazy"><% else %><span class="silvershop-checkout-line__placeholder"><% include SilverShop/Storefront/Icon Name='box' %></span><% end_if %>
</div>
<div class="silvershop-checkout-line__body">
    <p class="silvershop-checkout-line__title">$TableTitle</p>
    <% if $SubTitle %><p class="silvershop-checkout-line__subtitle">$SubTitle</p><% end_if %>
    <p class="silvershop-checkout-line__quantity"><%t SilverShop\Storefront.EmailQuantity "Quantity: {quantity}" quantity=$SilverShopQuantity %><% if $IsDecimalLine %><% if $DecimalQuantityUnit %> $DecimalQuantityUnit<% end_if %><% end_if %><% if $ShowUnitPrice %><% if $IsDecimalLine %>, $UnitPrice.Nice<% if $DecimalQuantityUnit %> / $DecimalQuantityUnit<% end_if %><% else_if $Quantity > 1 %>, <%t SilverShop\Storefront.CartUnitPrice "{price} each" price=$UnitPrice.Nice %><% end_if %><% end_if %></p>
    <% if $ModuleExists('silvershop-suite/personalisation') %><% include SilverShop/Personalisation/Includes/PersonalisationLineSummary %><% end_if %>
</div>
<p class="silvershop-checkout-line__total">$Total.Nice</p>
