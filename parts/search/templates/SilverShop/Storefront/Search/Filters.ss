<%-- The filters: one form that the browser sends as it is (GET), with a group of checkboxes per filter. The script applies
     a change at once and shows the new list without loading the page; without it there is a button. Folded under one
     "Filters" button when the column is narrow; beside the list when there is room. Argument: Filters. --%>
<details class="silvershop-filters" id="silvershop-filters" data-silvershop-filters>
    <summary class="silvershop-filters__summary">
        <span class="silvershop-filters__title"><%t SilverShop\Storefront.Filters "Filters" %></span>
        <% if $Filters.ActiveCount %><span class="silvershop-filters__chosen"><%t SilverShop\Storefront.FiltersChosen "{count} selected|{count} selected" count=$Filters.ActiveCount %></span><% end_if %>
        <% include SilverShop/Storefront/Icon Name='chevron-down' %>
    </summary>
    <form class="silvershop-filters__form" method="get" action="$Filters.Action" data-silvershop-filters-form>
        <% loop $Filters.Fields %><input type="hidden" name="$Name.ATT" value="$Value.ATT"><% end_loop %>
        <% loop $Filters.Facets %><% include SilverShop/Storefront/Search/FilterFacet %><% end_loop %>
        <button class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block silvershop-filters__apply" type="submit"><%t SilverShop\Storefront.FiltersApply "Show products" %></button>
    </form>
</details>
