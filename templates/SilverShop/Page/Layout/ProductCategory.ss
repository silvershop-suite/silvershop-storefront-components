<%-- Product listing / gallery page (PLP). Scope: the ProductCategoryController /
     ProductCategory record. Composed from overridable Includes/Category/* parts. The
     facet sidebar is soft-dep guarded on silvershop/search (omitted when absent, and the
     grid goes full-width via .plp--no-facets). The grid reuses the ProductCard atom;
     core provides $Products (facet-narrowed, sorted, paginated) and $Sorter. --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>

    <% include SilverShop/Storefront/Includes/Category/Header %>

    <div class="plp<% if not $ModuleExists('silvershop-suite/search') || not $SearchFacets %> plp--no-facets<% end_if %>">
        <% include SilverShop/Storefront/Includes/Category/Facets %>

        <div class="plp__main">
            <% include SilverShop/Storefront/Includes/Category/Toolbar %>

            <% include SilverShop/Storefront/Includes/ActiveFilters Chips=$ActiveFilters %>

            <% if $Products %>
                <%-- Opt-in card cache (silvershop-suite/card-cache). When enabled, prime the whole page
                     with one query and emit stored card HTML; otherwise render the ProductCard atom live.
                     Both $CardCacheEnabled and $CachedCard are undefined (falsy) without the module. --%>
                <% if $CardCacheEnabled %>$PrimeProductCardCache$CardCacheSecurityField<% end_if %>
                <ul class="product-grid product-grid--3" aria-label="<%t SilverShop\Storefront.Products "products" %>">
                    <% loop $Products %>
                        <% if $Up.CardCacheEnabled %>$CachedCard($Pos)<% else %><% include SilverShop/Storefront/Includes/ProductCard QuickView=true, Eager=$Pos %><% end_if %>
                    <% end_loop %>
                </ul>

                <% include SilverShop/Storefront/Includes/Category/Pagination %>
            <% else %>
                <p class="plp__empty"><%t SilverShop\Storefront.NoProducts "No products match your filters yet." %></p>
            <% end_if %>

            <% if $Content %>
                <div class="plp__seo prose">
                    $Content
                </div>
            <% end_if %>
        </div>
    </div>
</div>
