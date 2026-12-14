<%-- The products found, as the category part's list, or what to do when there are none. Scope: the search page. --%>
<% if $SilverShopSearch.Products %>
    <% include SilverShop/Storefront/Category/CategoryProducts SilverShopCategory=$SilverShopSearch, SilverShopCategoryPart=$SilverShopSearchPart %>
<% else %>
    <% include SilverShop/Storefront/Search/SearchEmpty %>
<% end_if %>
