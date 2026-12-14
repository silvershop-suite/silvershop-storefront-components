<%-- Search page: title and search field, then the filters beside the list. The pieces live in SilverShop/Storefront/Search;
     the list (number, sort list, cards, page numbers) is the category part's. Scope: the search page. --%>
<div class="silvershop-ui silvershop-search $SilverShopContainerClass">
    <% include SilverShop/Storefront/Search/SearchHead %>
    <p class="silvershop-ui-hidden-text" role="status" data-silvershop-listing-status></p>
    <div class="silvershop-listing<% if $SilverShopSearch.Filters %> silvershop-listing--filters<% end_if %>" data-silvershop-listing>
        <% if $SilverShopSearch.Filters %><% include SilverShop/Storefront/Search/Filters Filters=$SilverShopSearch.Filters %><% end_if %>
        <div class="silvershop-listing__main">
            <% if $SilverShopSearch.Filters %><% include SilverShop/Storefront/Search/ActiveFilters Filters=$SilverShopSearch.Filters %><% end_if %>
            <% include SilverShop/Storefront/Search/SearchResults %>
        </div>
    </div>
</div>
