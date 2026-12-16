<%-- The list: number of products and sort list, the filters that are on, cards and page numbers. Arguments:
     SilverShopCategory, what the list shows (Products, Total, CountLabel, SortOptions, SortFields, Pages, PreviousLink,
     NextLink), SilverShopCategoryPart, whether a script sends the sort list, and Filters, when the list has them; the
     category page passes its own, the search page the search's. Passed on to the includes, because an include doesn't hand
     its arguments down. --%>
<section class="silvershop-category__products" aria-labelledby="silvershop-category-products" tabindex="-1" data-silvershop-category-products>
    <h2 class="silvershop-ui-hidden-text" id="silvershop-category-products"><%t SilverShop\Storefront.CategoryProducts "Products" %></h2>
    <% include SilverShop/Storefront/Category/CategoryToolbar SilverShopCategory=$SilverShopCategory, SilverShopCategoryPart=$SilverShopCategoryPart, Filters=$Filters %>
    <% if $Filters %><% include SilverShop/Storefront/Search/ActiveFilters Filters=$Filters %><% end_if %>
    <% if $SilverShopCategory.Products %>
        <% include SilverShop/Storefront/Card/ProductGrid Products=$SilverShopCategory.Products %>
        <% include SilverShop/Storefront/Category/CategoryPagination SilverShopCategory=$SilverShopCategory %>
    <% end_if %>
</section>
