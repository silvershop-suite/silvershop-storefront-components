<%-- Featured brand card for the brands index spotlight strip. Scope: a
     silvershop/brands Brand (Link, Title, Description, Logo, Products). Larger
     than the directory card — logo + name + tagline + product count + CTA.
     Styling: .brand-feature in _components.scss (brands section). --%>
<li class="brand-feature">
    <a class="brand-feature__link" href="$Link">
        <span class="brand-feature__logo">
            <% if $Logo %>
                <img class="brand-feature__logo-img" src="$Logo.Fit(160,160).URL" alt="$Title.ATT" loading="lazy">
            <% else %>
                <span aria-hidden="true">$Title.LimitCharacters(1, '')</span>
            <% end_if %>
        </span>
        <h3 class="brand-feature__name">$Title.XML</h3>
        <% if $Description %><p class="brand-feature__tagline">$Description.Summary(18)</p><% else %><span></span><% end_if %>
        <span></span>
        <span class="brand-feature__foot">
            <% if $Products.Count %><span class="brand-feature__count"><%t SilverShop\Storefront.BrandProductCount '{count} product|{count} products' count=$Products.Count %></span><% else %><span></span><% end_if %>
            <span class="brand-feature__cta"><%t SilverShop\Storefront.ShopBrand "Shop brand" %> <svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-arrow-right"/></svg></span>
        </span>
    </a>
</li>
