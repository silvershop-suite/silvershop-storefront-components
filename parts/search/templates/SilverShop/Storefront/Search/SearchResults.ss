<%-- The products found, as the category part's list, and what to do when there are none. Scope: the search page. --%>
<% include SilverShop/Storefront/Category/CategoryProducts SilverShopCategory=$SilverShopSearch, SilverShopCategoryPart=$SilverShopSearchPart, Filters=$SilverShopSearch.Filters %>
<% if not $SilverShopSearch.Products %><% include SilverShop/Storefront/Search/SearchEmpty %><% end_if %>
