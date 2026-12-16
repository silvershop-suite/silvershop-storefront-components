<%-- The filters: one form that the browser sends as it is (GET), with a group of checkboxes per filter. Beside the list when
     there is room. On a small screen the script shows them in a panel from the side (the template below), opened by the
     button above the list; without it they fold out here and have a button of their own. The script applies a change at once
     and shows the new list without loading the page. Argument: Filters. --%>
<details class="silvershop-filters" id="silvershop-filters" data-silvershop-filters<% if $SilverShopSearchPart.JS %> data-silvershop-filters-scripted<% end_if %>>
    <summary class="silvershop-filters__summary">
        <span class="silvershop-filters__title"><%t SilverShop\Storefront.Filters "Filters" %></span>
        <% if $Filters.ActiveCount %><span class="silvershop-filters__chosen"><%t SilverShop\Storefront.FiltersChosen "{count} selected|{count} selected" count=$Filters.ActiveCount %></span><% end_if %>
        <% include SilverShop/Storefront/Icon Name='chevron-down' %>
    </summary>
    <form class="silvershop-filters__form" method="get" action="$Filters.Action" data-silvershop-filters-form>
        <h2 class="silvershop-filters__heading"><%t SilverShop\Storefront.Filters "Filters" %></h2>
        <% loop $Filters.Fields %><input type="hidden" name="$Name.ATT" value="$Value.ATT"><% end_loop %>
        <% loop $Filters.Facets %><% include SilverShop/Storefront/Search/FilterFacet %><% end_loop %>
        <button class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block silvershop-filters__apply" type="submit"><%t SilverShop\Storefront.FiltersApply "Show products" %></button>
    </form>
    <% if $SilverShopSearchPart.JS %><template data-silvershop-filters-template>
        <dialog class="silvershop-ui silvershop-filters-panel" aria-labelledby="silvershop-filters-panel-title" data-silvershop-filters-panel>
            <div class="silvershop-filters-panel__head">
                <h2 class="silvershop-filters-panel__title" id="silvershop-filters-panel-title" tabindex="-1"><%t SilverShop\Storefront.Filters "Filters" %></h2>
                <button class="silvershop-ui-button silvershop-ui-button--icon" type="button" data-silvershop-filters-close aria-label="<%t SilverShop\Storefront.CloseFilters "Close filters" %>"><% include SilverShop/Storefront/Icon Name='close' %></button>
            </div>
            <p class="silvershop-ui-hidden-text" role="status" data-silvershop-filters-status></p>
            <div class="silvershop-filters-panel__body" data-silvershop-filters-slot></div>
            <div class="silvershop-filters-panel__foot"><button class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block" type="button" data-silvershop-filters-close><%t SilverShop\Storefront.ShowResults "Show results" %></button></div>
        </dialog>
    </template><% end_if %>
</details>
