<%-- Nothing to show, with a next step: the page number is too high, the filters leave nothing, the words found nothing,
     or the shop has no products. Scope: the search page. --%>
<% if $SilverShopSearch.Total %>
    <div class="silvershop-category-empty">
        <% include SilverShop/Storefront/Icon Name='box' %>
        <p><%t SilverShop\Storefront.CategoryPageEmpty "No products on this page" %></p>
        <a class="silvershop-ui-button silvershop-ui-button--primary" href="$SilverShopSearch.FirstPageLink"><%t SilverShop\Storefront.CategoryFirstPage "To the first page" %></a>
    </div>
<% else_if $SilverShopSearch.Filters.HasActive %>
    <% include SilverShop/Storefront/Search/FiltersEmpty Filters=$SilverShopSearch.Filters %>
<% else_if $SilverShopSearch.Query %>
    <div class="silvershop-category-empty silvershop-search-empty">
        <% include SilverShop/Storefront/Icon Name='search' %>
        <p><%t SilverShop\Storefront.SearchNoResults "No products found for “{query}”" query=$SilverShopSearch.Query %></p>
        <p class="silvershop-search-empty__tip"><%t SilverShop\Storefront.SearchTips "Check the spelling, or try a shorter or more general word." %></p>
        <a class="silvershop-ui-button silvershop-ui-button--primary" href="$SilverShopSearch.AllLink"><%t SilverShop\Storefront.SearchAll "View all products" %></a>
        <% if $SilverShopSearch.Categories %>
            <nav class="silvershop-category-links silvershop-search-empty__categories" aria-labelledby="silvershop-search-categories">
                <p class="silvershop-search-empty__tip" id="silvershop-search-categories"><%t SilverShop\Storefront.SearchBrowse "Or choose a category" %></p>
                <ul class="silvershop-category-links__list" role="list">
                    <% loop $SilverShopSearch.Categories %><li class="silvershop-category-links__item"><a class="silvershop-category-links__link" href="$Link">$MenuTitle</a></li><% end_loop %>
                </ul>
            </nav>
        <% end_if %>
    </div>
<% else %>
    <div class="silvershop-category-empty">
        <% include SilverShop/Storefront/Icon Name='box' %>
        <p><%t SilverShop\Storefront.CategoryEmpty "No products here yet" %></p>
    </div>
<% end_if %>
