<%-- No products to show: the page number is too high, or the category is empty. An empty category with subcategories only
     shows those. Scope: the category page. --%>
<% if $SilverShopCategory.Total %>
    <div class="silvershop-category-empty">
        <% include SilverShop/Storefront/Icon Name='box' %>
        <p><%t SilverShop\Storefront.CategoryPageEmpty "No products on this page" %></p>
        <a class="silvershop-ui-button silvershop-ui-button--primary" href="$SilverShopCategory.FirstPageLink"><%t SilverShop\Storefront.CategoryFirstPage "To the first page" %></a>
    </div>
<% else_if not $SilverShopCategory.Subcategories %>
    <div class="silvershop-category-empty">
        <% include SilverShop/Storefront/Icon Name='box' %>
        <p><%t SilverShop\Storefront.CategoryEmpty "No products here yet" %></p>
        <% if $SilverShopCategory.ParentCategory %><% with $SilverShopCategory.ParentCategory %><a class="silvershop-ui-button silvershop-ui-button--primary" href="$Link"><%t SilverShop\Storefront.CategoryBackTo "Back to {title}" title=$MenuTitle %></a><% end_with %><% end_if %>
    </div>
<% end_if %>
