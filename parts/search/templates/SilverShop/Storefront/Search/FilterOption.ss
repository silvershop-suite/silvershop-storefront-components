<%-- One value of a filter: a checkbox with the value's name, a colour dot when it has one, and the number of products.
     Scope: an option of a filter. --%>
<li class="silvershop-filter__option">
    <input class="silvershop-filter__input" type="checkbox" id="$Id.ATT" name="$InputName.ATT" value="$Value.ATT"<% if $Active %> checked<% end_if %>>
    <label class="silvershop-filter__label" for="$Id.ATT"<% if $Swatch %> title="$Label.ATT"<% end_if %>><% if $Swatch %><% include SilverShop/Storefront/Swatch Colour=$Swatch %><% end_if %><span class="silvershop-filter__name">$Label</span> <span class="silvershop-filter__count" aria-hidden="true">$Count</span><span class="silvershop-ui-hidden-text"> (<%t SilverShop\Storefront.ProductCount "{count} product|{count} products" count=$Count %>)</span></label>
</li>
