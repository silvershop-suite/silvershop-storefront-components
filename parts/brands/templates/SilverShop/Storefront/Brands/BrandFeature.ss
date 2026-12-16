<%-- One featured brand: logo, name, what it is in a line, the number of products. Scope: a brand of SilverShopBrands. --%>
<a class="silvershop-brand-feature" href="$Link">
    <span class="silvershop-brand-feature__logo"><% if $Logo %><img src="$Logo.Fit(160,160).URL" alt="" loading="lazy"><% else %><span aria-hidden="true">$Initial</span><% end_if %></span>
    <h3 class="silvershop-brand-feature__name">$Title</h3>
    <% if $Summary %><p class="silvershop-brand-feature__summary">$Summary</p><% end_if %>
    <span class="silvershop-brand-feature__foot">
        <span class="silvershop-brand-feature__count">$CountLabel</span>
        <span class="silvershop-brand-feature__more"><%t SilverShop\Storefront.ShopBrand "Shop brand" %> <% include SilverShop/Storefront/Icon Name='arrow-right' %></span>
    </span>
</a>
