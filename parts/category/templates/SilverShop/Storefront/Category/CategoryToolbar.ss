<%-- The button that opens the filters (small screens, with the script), number of products and the sort list: a form that
     opens the same page in another order. The script sends it as soon as an order is chosen; without it there is a button.
     Scope: the category page. --%>
<div class="silvershop-category-toolbar">
    <% if $Filters && $SilverShopSearchPart.JS %><button class="silvershop-ui-button silvershop-category-toolbar__filters" type="button" aria-haspopup="dialog" data-silvershop-filters-open><% include SilverShop/Storefront/Icon Name='filter' %> <%t SilverShop\Storefront.Filters "Filters" %></button><% end_if %>
    <p class="silvershop-category-toolbar__count">$SilverShopCategory.CountLabel</p>
    <% if $SilverShopCategory.Total > 1 && $SilverShopCategory.SortOptions.Count > 1 %>
        <form class="silvershop-category-toolbar__sort" method="get" action="$Link"<% if $SilverShopCategoryPart.JS %> data-silvershop-category-sort<% end_if %>>
            <% loop $SilverShopCategory.SortFields %><input type="hidden" name="$Name.ATT" value="$Value.ATT"><% end_loop %>
            <label class="silvershop-category-toolbar__label" for="silvershop-category-sort"><%t SilverShop\Storefront.SortBy "Sort by" %></label>
            <span class="silvershop-ui-select">
                <select class="silvershop-ui-input silvershop-ui-select__input" id="silvershop-category-sort" name="sort">
                    <% loop $SilverShopCategory.SortOptions %><option value="$Name.ATT"<% if $IsCurrent %> selected<% end_if %>>$Title</option><% end_loop %>
                </select>
                <% include SilverShop/Storefront/Icon Name='chevron-down' %>
            </span>
            <button class="silvershop-ui-button silvershop-category-toolbar__apply" type="submit" data-silvershop-category-apply><%t SilverShop\Storefront.SortApply "Apply" %></button>
        </form>
    <% end_if %>
</div>
