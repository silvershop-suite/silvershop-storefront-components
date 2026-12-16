<%-- Title and search field. A new search starts without filters and in the search's own order. Scope: the search page. --%>
<div class="silvershop-search__head">
    <h1 class="silvershop-search__title">$Title</h1>
    <form class="silvershop-search-form" role="search" method="get" action="$Link">
        <label class="silvershop-ui-hidden-text" for="silvershop-search-q"><%t SilverShop\Storefront.SearchLabel "Search the shop" %></label>
        <input class="silvershop-ui-input silvershop-search-form__input" id="silvershop-search-q" type="search" name="q" value="$SilverShopSearch.Query.ATT" placeholder="<%t SilverShop\Storefront.SearchPlaceholder "Search products…" %>" autocomplete="off" enterkeyhint="search">
        <button class="silvershop-ui-button silvershop-ui-button--primary silvershop-search-form__button" type="submit"><% include SilverShop/Storefront/Icon Name='search' %> <%t SilverShop\Storefront.Search "Search" %></button>
    </form>
</div>
