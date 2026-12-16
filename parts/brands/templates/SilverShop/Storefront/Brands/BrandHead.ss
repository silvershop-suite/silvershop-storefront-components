<%-- The head of a brand's page. Scope: SilverShopBrand. --%>
<header class="silvershop-brand__head<% if $Brand.Banner.exists %> silvershop-brand__head--banner<% end_if %>">
    <% if $Brand.Banner.exists %><img class="silvershop-brand__banner" src="$Brand.Banner.Fill(1600,440).URL" alt="" width="1600" height="440"><% end_if %>
    <div class="silvershop-brand__about">
        <span class="silvershop-brand__logo"><% if $Brand.Logo.exists %><img src="$Brand.Logo.Fit(220,220).URL" alt=""><% else %><span aria-hidden="true">$Initial</span><% end_if %></span>
        <div class="silvershop-brand__text">
            <h1 class="silvershop-brand__title">$Title</h1>
            <% if $List.Total %><p class="silvershop-brand__count"><% include SilverShop/Storefront/Icon Name='box' %> <%t SilverShop\Storefront.BrandProductCount "{count} product|{count} products" count=$List.Total %></p><% end_if %>
            <% if $Brand.Content %><div class="silvershop-brand__content">$Brand.Content</div><% else_if $Brand.Description %><p class="silvershop-brand__content">$Brand.Description</p><% end_if %>
            <% if $Brand.Website %><p class="silvershop-brand__website"><a href="$Brand.Website.ATT" rel="nofollow noopener" target="_blank"><%t SilverShop\Brands\BrandsPage.VisitWebsite "Visit website" %> <% include SilverShop/Storefront/Icon Name='external' %></a></p><% end_if %>
        </div>
    </div>
</header>
