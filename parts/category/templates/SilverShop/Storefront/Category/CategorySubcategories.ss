<%-- Links to the subcategories. Scope: the category page. --%>
<% if $SilverShopCategory.Subcategories %>
    <nav class="silvershop-category-links" aria-label="<%t SilverShop\Storefront.CategorySubcategories "Categories" %>">
        <ul class="silvershop-category-links__list" role="list">
            <% loop $SilverShopCategory.Subcategories %><li class="silvershop-category-links__item"><a class="silvershop-category-links__link" href="$Link">$MenuTitle</a></li><% end_loop %>
        </ul>
    </nav>
<% end_if %>
