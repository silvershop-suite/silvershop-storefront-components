<%-- Category page. The parts live in SilverShop/Storefront/Category, the product card in SilverShop/Storefront/Card; a site
     overrides the one it wants to change. --%>
<div class="silvershop-ui silvershop-category $SilverShopContainerClass">
    <% include SilverShop/Storefront/Category/CategoryHead %>
    <% include SilverShop/Storefront/Category/CategorySubcategories %>
    <% if $SilverShopCategory.Products %>
        <section class="silvershop-category__products" aria-labelledby="silvershop-category-products" tabindex="-1" data-silvershop-category-products>
            <h2 class="silvershop-ui-hidden-text" id="silvershop-category-products"><%t SilverShop\Storefront.CategoryProducts "Products" %></h2>
            <% include SilverShop/Storefront/Category/CategoryToolbar %>
            <% include SilverShop/Storefront/Card/ProductGrid Products=$SilverShopCategory.Products %>
            <% include SilverShop/Storefront/Category/CategoryPagination %>
        </section>
    <% else %>
        <% include SilverShop/Storefront/Category/CategoryEmpty %>
    <% end_if %>
</div>
$ElementalArea
