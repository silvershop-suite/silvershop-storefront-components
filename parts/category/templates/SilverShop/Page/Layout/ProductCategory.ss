<%-- Category page. The parts live in SilverShop/Storefront/Category, the product card in SilverShop/Storefront/Card and the
     filters (with silvershop-suite/search) in SilverShop/Storefront/Search; a site overrides the one it wants to change. --%>
<div class="silvershop-ui silvershop-category $SilverShopContainerClass">
    <% include SilverShop/Storefront/Category/CategoryHead %>
    <% include SilverShop/Storefront/Category/CategorySubcategories %>
    <% if $SilverShopFilters %>
        <p class="silvershop-ui-hidden-text" role="status" data-silvershop-listing-status></p>
        <div class="silvershop-listing silvershop-listing--filters" data-silvershop-listing>
            <% include SilverShop/Storefront/Search/Filters Filters=$SilverShopFilters %>
            <div class="silvershop-listing__main">
                <% include SilverShop/Storefront/Search/ActiveFilters Filters=$SilverShopFilters %>
                <% if $SilverShopCategory.Products %>
                    <% include SilverShop/Storefront/Category/CategoryProducts SilverShopCategory=$SilverShopCategory, SilverShopCategoryPart=$SilverShopCategoryPart %>
                <% else_if $SilverShopFilters.HasActive && not $SilverShopCategory.Total %>
                    <% include SilverShop/Storefront/Search/FiltersEmpty Filters=$SilverShopFilters %>
                <% else %>
                    <% include SilverShop/Storefront/Category/CategoryEmpty %>
                <% end_if %>
            </div>
        </div>
    <% else_if $SilverShopCategory.Products %>
        <% include SilverShop/Storefront/Category/CategoryProducts SilverShopCategory=$SilverShopCategory, SilverShopCategoryPart=$SilverShopCategoryPart %>
    <% else %>
        <% include SilverShop/Storefront/Category/CategoryEmpty %>
    <% end_if %>
</div>
$ElementalArea
