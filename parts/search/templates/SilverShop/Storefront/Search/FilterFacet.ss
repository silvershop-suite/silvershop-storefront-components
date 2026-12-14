<%-- One filter: a group of checkboxes with its name; after a few values the rest under "Show more". Scope: a filter of
     Filters.Facets. --%>
<fieldset class="silvershop-filter" id="$Id.ATT" data-silvershop-filter="$Name.ATT">
    <legend class="silvershop-filter__legend">$Title</legend>
    <ul class="silvershop-filter__options<% if $IsSwatch %> silvershop-filter__options--swatches<% end_if %>" role="list">
        <% loop $Shown %><% include SilverShop/Storefront/Search/FilterOption %><% end_loop %>
    </ul>
    <% if $More %>
        <details class="silvershop-filter__more"<% if $MoreOpen %> open<% end_if %>>
            <summary class="silvershop-filter__more-toggle"><%t SilverShop\Storefront.FiltersMore "Show {count} more" count=$More.Count %></summary>
            <ul class="silvershop-filter__options<% if $IsSwatch %> silvershop-filter__options--swatches<% end_if %>" role="list">
                <% loop $More %><% include SilverShop/Storefront/Search/FilterOption %><% end_loop %>
            </ul>
        </details>
    <% end_if %>
</fieldset>
