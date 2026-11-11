<%-- Single brand landing (silvershop/brands BrandsPageController::show). Theme
     override of the module's default. A brand hero (banner / logo / name /
     description / manufacturer website) followed by that brand's products in the
     storefront PLP grid, reusing the shared ProductCard include (read-only) so
     cards match the rest of the shop and re-skin at runtime.

     Scope: the controller customises in $Brand (the Brand), $Products
     (PaginatedList) and $Title (= brand name). $Facets is also built when
     silvershop/search is installed; faceted refinement within a brand is surfaced
     by the search integration (which owns the facet drawer + its JS), so this
     template renders the listing full-width and leaves $Facets untouched — no
     data is lost.

     Guard: namespaced to the brands page type, so only resolved when
     silvershop/brands is installed. --%>
<div class="container">
    <nav class="breadcrumb" aria-label="<%t SilverShop\Storefront.Breadcrumb "Breadcrumb" %>">
        <ol>
            <li><a href="$BaseHref"><%t SilverShop\Storefront.Home "Home" %></a></li>
            <li><a href="$Link">$MenuTitle.XML</a></li>
            <li><span aria-current="page">$Brand.Title.XML</span></li>
        </ol>
    </nav>

    <% with $Brand %>
        <header class="brand-hero<% if $Banner %> brand-hero--has-banner<% end_if %>">
            <% if $Banner %>
                <div class="brand-hero__banner">
                    <img src="$Banner.Fill(1600,440).URL" alt="" loading="eager" width="1600" height="440">
                </div>
            <% end_if %>
            <div class="brand-hero__body">
                <span class="brand-hero__logo">
                    <% if $Logo %>
                        <img class="brand-hero__logo-img" src="$Logo.Fit(220,132).URL" alt="$Title.ATT">
                    <% else %>
                        <span class="brand-hero__monogram" aria-hidden="true">$Title.LimitCharacters(1, '')</span>
                    <% end_if %>
                </span>
                <div class="brand-hero__text">
                    <h1 class="brand-hero__title">$Title.XML</h1>
                    <% if $Products.Count %>
                        <div class="brand-hero__meta">
                            <span><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-box"/></svg> <%t SilverShop\Storefront.BrandProductCount '{count} product|{count} products' count=$Products.Count %></span>
                        </div>
                    <% end_if %>
                    <% if $Content %>
                        <div class="brand-hero__desc prose">$Content</div>
                    <% else_if $Description %>
                        <div class="brand-hero__desc prose">$Description</div>
                    <% end_if %>
                    <% if $Website %>
                        <div class="brand-hero__actions">
                            <a class="brand-hero__website" href="$Website.ATT" rel="nofollow noopener" target="_blank">
                                <%t SilverShop\Brands\BrandsPage.VisitWebsite "Visit website" %>
                                <svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-external"/></svg>
                            </a>
                        </div>
                    <% end_if %>
                </div>
            </div>
        </header>
    <% end_with %>

    <section class="brand-products" aria-label="<%t SilverShop\Storefront.BrandProducts "Products" %>">
        <div class="toolbar">
            <p class="toolbar__count"><%t SilverShop\Storefront.BrandProductCount '{count} product|{count} products' count=$Products.TotalItems %></p>
        </div>

        <% if $Products.Count %>
            <ul class="product-grid">
                <% loop $Products %>
                    <% include SilverShop/Storefront/Includes/ProductCard Eager=$Pos %>
                <% end_loop %>
            </ul>

            <% if $Products.MoreThanOnePage %>
                <nav class="pagination" aria-label="<%t SilverShop\Storefront.Pagination "Pagination" %>">
                    <% if $Products.NotFirstPage %>
                        <a class="pagination__prev" href="$Products.PrevLink" rel="prev"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.PrevPage "Previous" %></a>
                    <% else %>
                        <span class="pagination__prev" aria-disabled="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.PrevPage "Previous" %></span>
                    <% end_if %>
                    <% loop $Products.PaginationSummary(4) %>
                        <% if $CurrentBool %>
                            <a class="pagination__page" href="$Link" aria-current="page">$PageNum</a>
                        <% else_if $Link %>
                            <a class="pagination__page" href="$Link">$PageNum</a>
                        <% else %>
                            <span class="pagination__ellipsis" aria-hidden="true">&hellip;</span>
                        <% end_if %>
                    <% end_loop %>
                    <% if $Products.NotLastPage %>
                        <a class="pagination__next" href="$Products.NextLink" rel="next"><%t SilverShop\Storefront.NextPage "Next" %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-right"/></svg></a>
                    <% end_if %>
                </nav>
            <% end_if %>
        <% else %>
            <p class="brand-products__empty"><%t SilverShop\Brands\BrandsPage.NoProducts "No products in this brand yet." %></p>
        <% end_if %>
    </section>
</div>
