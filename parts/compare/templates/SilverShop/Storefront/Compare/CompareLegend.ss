<%-- What the marks in the table mean. Scope: the compare page. --%>
<% if $SilverShopCompare.DifferencesLabel %>
    <ul class="silvershop-compare__legend" role="list">
        <li class="silvershop-compare__legend-item"><span class="silvershop-compare__swatch" aria-hidden="true"></span> <%t SilverShop\Storefront.LegendDiffer "Highlighted rows differ between the products" %></li>
        <li class="silvershop-compare__legend-item"><span class="silvershop-compare__yes"><% include SilverShop/Storefront/Icon Name='check' %></span> <%t SilverShop\Storefront.LegendYes "Yes / available" %></li>
        <li class="silvershop-compare__legend-item"><span class="silvershop-compare__none" aria-hidden="true">—</span> <%t SilverShop\Storefront.LegendNa "Not applicable" %></li>
    </ul>
<% end_if %>
