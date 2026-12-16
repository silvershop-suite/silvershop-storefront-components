<%-- The category's products with the filters (silvershop-suite/search) beside them. One include, so a site can place the
     list in its own category page. The page needs the class silvershop-category around it. Scope: the category page. --%>
<% if $SilverShopFilters %>
    <p class="silvershop-ui-hidden-text" role="status" data-silvershop-listing-status></p>
    <div class="silvershop-listing silvershop-listing--filters" data-silvershop-listing>
        <% include SilverShop/Storefront/Search/Filters Filters=$SilverShopFilters %>
        <div class="silvershop-listing__main">
            <% include SilverShop/Storefront/Category/CategoryProducts SilverShopCategory=$SilverShopCategory, SilverShopCategoryPart=$SilverShopCategoryPart, Filters=$SilverShopFilters %>
            <% if not $SilverShopCategory.Products %>
                <% if $SilverShopFilters.HasActive && not $SilverShopCategory.Total %>
                    <% include SilverShop/Storefront/Search/FiltersEmpty Filters=$SilverShopFilters %>
                <% else %>
                    <% include SilverShop/Storefront/Category/CategoryEmpty %>
                <% end_if %>
            <% end_if %>
        </div>
    </div>
<% else_if $SilverShopCategory.Products %>
    <% include SilverShop/Storefront/Category/CategoryProducts SilverShopCategory=$SilverShopCategory, SilverShopCategoryPart=$SilverShopCategoryPart %>
<% else %>
    <% include SilverShop/Storefront/Category/CategoryEmpty %>
<% end_if %>
