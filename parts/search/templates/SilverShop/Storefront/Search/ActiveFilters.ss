<%-- The filters that are on, each a link to the same list without it, and one to clear them all. Search words and order
     stay. Argument: Filters. --%>
<% if $Filters.HasActive %>
    <div class="silvershop-active-filters">
        <h2 class="silvershop-ui-hidden-text" id="silvershop-active-filters"><%t SilverShop\Storefront.ActiveFilters "Active filters" %></h2>
        <ul class="silvershop-active-filters__list" role="list" aria-labelledby="silvershop-active-filters">
            <% loop $Filters.Active %>
                <li class="silvershop-active-filters__item"><a class="silvershop-active-filters__chip" href="$Link" rel="nofollow" data-silvershop-listing-link aria-label="<%t SilverShop\Storefront.RemoveFilter "Remove filter: {label}" label=$Name %>"><% if $Swatch %><% include SilverShop/Storefront/Swatch Colour=$Swatch %><% end_if %>$Label <% include SilverShop/Storefront/Icon Name='close' %></a></li>
            <% end_loop %>
        </ul>
        <a class="silvershop-ui-link silvershop-active-filters__clear" href="$Filters.ClearLink" rel="nofollow" data-silvershop-listing-link><%t SilverShop\Storefront.ClearAll "Clear all" %></a>
    </div>
<% end_if %>
