<%-- Search results page (silvershop/search SearchPage).

     The full results page the header instant-search "see all results" links to.
     Reuses the PLP visual system: the faceted sidebar (silvershop/search FacetView,
     guarded — only rendered when the backend returns facets with options), the
     product-card grid (read-only include of ProductCard, so every search hit looks
     exactly like a listing card) and the shared pagination styling. A refine-search
     field GETs back to this page (?q=…), keeping the whole query state in the URL.

     Controller scope (SearchPageController::index):
       $Title  – page title            $Query   – the free-text terms
       $Total  – total match count      $Results – PaginatedList of Product hits
       $Facets – FacetView ArrayList (each: Name, Title, Options[Label,Count,Active,Swatch,Link])

     When the search backend yields no facets the layout collapses to a single
     full-width results column (no empty sidebar track). --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>

    <header class="plp-header search-header">
        <h1>$Title.XML</h1>
        <form class="search-refine" role="search" method="get" action="$Link">
            <label class="visually-hidden" for="search-q"><%t SilverShop\Storefront.Search "Search" %></label>
            <input class="input search-refine__input" id="search-q" type="search" name="q" value="$Query.ATT" placeholder="<%t SilverShop\Storefront.SearchPlaceholder "Search products…" %>" autocomplete="off">
            <button class="btn" type="submit"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-search"/></svg> <span><%t SilverShop\Storefront.Search "Search" %></span></button>
        </form>
    </header>

    <% if $Facets && $Facets.Count %>
        <div class="plp">
            <% include SilverShop/Storefront/Includes/Search/Facets %>
            <div class="drawer-backdrop"></div>
            <div class="plp__main">
                <% include SilverShop/Storefront/Includes/Search/Results %>
            </div>
        </div>
    <% else %>
        <div class="plp__main search-results--solo">
            <% include SilverShop/Storefront/Includes/Search/Results %>
        </div>
    <% end_if %>
</div>
