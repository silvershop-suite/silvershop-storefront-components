<%-- The filters leave no products. The filters and the active ones stay beside and above this. Argument: Filters. --%>
<div class="silvershop-category-empty">
    <% include SilverShop/Storefront/Icon Name='search' %>
    <p><%t SilverShop\Storefront.FiltersNoMatch "No products match these filters" %></p>
    <a class="silvershop-ui-button silvershop-ui-button--primary" href="$Filters.ClearLink" data-silvershop-listing-link><%t SilverShop\Storefront.FiltersClear "Clear the filters" %></a>
</div>
