<%-- Search results column: a toolbar (result count + query echo, plus the mobile
     Filters button when facets are present), the product-card grid, and pagination.
     Reuses the ProductCard atom read-only so hits match the PLP/home cards, and the
     shared .pagination styling. Shows a friendly empty state when nothing matched.
     Rendered in the controller scope, so $Total/$Query/$Results/$Facets resolve. --%>
<div class="toolbar">
    <% if $Facets && $Facets.Count %>
        <button class="btn btn--secondary btn--sm toolbar__filters" type="button" data-facets-open aria-controls="facets"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-filter"/></svg> <%t SilverShop\Storefront.Filters "Filters" %></button>
    <% end_if %>
    <p class="toolbar__count"><strong>$Total</strong> <% if $Query %><%t SilverShop\Storefront.ResultsForQuery 'results for &ldquo;{query}&rdquo;' query=$Query %><% else %><%t SilverShop\Storefront.ProductsLabel "products" %><% end_if %></p>
</div>

<% include SilverShop/Storefront/Includes/ActiveFilters FacetList=$Facets %>

<% if $Results %>
    <ul class="product-grid<% if $Facets && $Facets.Count %> product-grid--3<% end_if %>" aria-label="<%t SilverShop\Storefront.Products "Products" %>">
        <% loop $Results %>
            <% include SilverShop/Storefront/Includes/ProductCard Eager=$Pos %>
        <% end_loop %>
    </ul>

    <% if $Results.MoreThanOnePage %>
        <nav class="pagination" aria-label="<%t SilverShop\Storefront.Pagination "Pagination" %>">
            <% if $Results.NotFirstPage %>
                <a class="pagination__prev" href="$Results.PrevLink" rel="nofollow"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.Previous "Previous" %></a>
            <% else %>
                <span class="pagination__prev" aria-disabled="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.Previous "Previous" %></span>
            <% end_if %>
            <% loop $Results.PaginationSummary(4) %>
                <% if $CurrentBool %>
                    <a class="pagination__page" href="$Link" aria-current="page">$PageNum</a>
                <% else_if $Link %>
                    <a class="pagination__page" href="$Link" rel="nofollow">$PageNum</a>
                <% else %>
                    <span class="pagination__ellipsis" aria-hidden="true">&hellip;</span>
                <% end_if %>
            <% end_loop %>
            <% if $Results.NotLastPage %>
                <a class="pagination__next" href="$Results.NextLink" rel="nofollow"><%t SilverShop\Storefront.Next "Next" %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-right"/></svg></a>
            <% else %>
                <span class="pagination__next" aria-disabled="true"><%t SilverShop\Storefront.Next "Next" %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-right"/></svg></span>
            <% end_if %>
        </nav>
    <% end_if %>
<% else %>
    <div class="search-empty">
        <span class="search-empty__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-search"/></svg></span>
        <h2><%t SilverShop\Storefront.NoResultsTitle "No results found" %></h2>
        <p><% if $Query %><%t SilverShop\Storefront.NoResultsFor 'We couldn&rsquo;t find anything for &ldquo;{query}&rdquo;. Try a different word or check the spelling.' query=$Query %><% else %><%t SilverShop\Storefront.NoResultsGeneric "Type a few words above to search the shop." %><% end_if %></p>
        <% if $StorefrontShopLink %>
            <div class="search-empty__actions"><a class="btn btn--primary" href="$StorefrontShopLink"><%t SilverShop\Storefront.BrowseAll "Browse all products" %></a></div>
        <% end_if %>
    </div>
<% end_if %>
