<%-- A price. Arguments: Price (a currency field), IsFrom (there are higher prices too), Unit (what the price is for, like
     kg), OldPrice (a currency field, crossed out). --%>
<p class="silvershop-ui-price<% if $OldPrice %> silvershop-ui-price--reduced<% end_if %>">
    <% if $IsFrom %><span class="silvershop-ui-price__from"><%t SilverShop\Storefront.PriceFrom "From" %></span><% end_if %>
    <span class="silvershop-ui-price__value">$Price.Nice</span>
    <% if $Unit %><span class="silvershop-ui-price__unit">/ $Unit</span><% end_if %>
    <% if $OldPrice %><s class="silvershop-ui-price__old"><span class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.PriceOld "Old price:" %> </span>$OldPrice.Nice</s><% end_if %>
</p>
