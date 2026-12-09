<%-- One line in the order summary, read-only. Scope: an order item. --%>
<div class="silvershop-checkout-line__media">
    <% if $Image.exists %><img src="$Image.Fill(128,128).URL" alt="" width="64" height="64" loading="lazy"><% else %><span class="silvershop-checkout-line__placeholder"><% include SilverShop/Storefront/Icon Name='box' %></span><% end_if %>
    <span class="silvershop-checkout-line__quantity"><span class="silvershop-ui-hidden-text"><%t SilverShop\Model\Order.Quantity "Quantity" %>: </span>$Quantity</span>
</div>
<div class="silvershop-checkout-line__body">
    <p class="silvershop-checkout-line__title">$TableTitle</p>
    <% if $SubTitle %><p class="silvershop-checkout-line__subtitle">$SubTitle</p><% end_if %>
    <% if $ModuleExists('silvershop-suite/personalisation') %><% include SilverShop/Personalisation/Includes/PersonalisationLineSummary %><% end_if %>
</div>
<p class="silvershop-checkout-line__total">$Total.Nice</p>
