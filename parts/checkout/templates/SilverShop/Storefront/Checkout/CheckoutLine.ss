<%-- One line in the order summary, read-only, also on the page after ordering (with ShowUnitPrice=true).
     Scope: an order item. --%>
<div class="silvershop-checkout-line__media">
    <% if $Image.exists %><img src="$Image.Fill(128,128).URL" alt="" width="64" height="64" loading="lazy"><% else %><span class="silvershop-checkout-line__placeholder"><% include SilverShop/Storefront/Icon Name='box' %></span><% end_if %>
    <span class="silvershop-checkout-line__quantity"><span class="silvershop-ui-hidden-text"><%t SilverShop\Model\Order.Quantity "Quantity" %>: </span>$SilverShopQuantity</span>
</div>
<div class="silvershop-checkout-line__body">
    <p class="silvershop-checkout-line__title">$TableTitle</p>
    <% if $SubTitle %><p class="silvershop-checkout-line__subtitle">$SubTitle</p><% end_if %>
    <% if $ShowUnitPrice %>
        <% if $IsDecimalLine %><p class="silvershop-checkout-line__subtitle">$UnitPrice.Nice<% if $DecimalQuantityUnit %> / $DecimalQuantityUnit<% end_if %></p>
        <% else_if $Quantity > 1 %><p class="silvershop-checkout-line__subtitle"><%t SilverShop\Storefront.CartUnitPrice "{price} each" price=$UnitPrice.Nice %></p><% end_if %>
    <% end_if %>
    <% if $ModuleExists('silvershop-suite/personalisation') %><% include SilverShop/Personalisation/Includes/PersonalisationLineSummary %><% end_if %>
</div>
<p class="silvershop-checkout-line__total">$Total.Nice</p>
