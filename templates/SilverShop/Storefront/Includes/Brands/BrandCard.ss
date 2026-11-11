<%-- Brand card atom for the brands index grid. Scope: a silvershop/brands Brand
     (Link, Title, Logo, Products). Logo-less brands fall back to a letter
     monogram so the grid stays even. Reused by the Featured strip and the A–Z
     grid. Styling: .brand-card in _components.scss (brands section). --%>
<li class="brand-card">
    <a class="brand-card__link" href="$Link">
        <span class="brand-card__logo">
            <% if $Logo %>
                <img class="brand-card__logo-img" src="$Logo.Fit(300,188).URL" alt="$Title.ATT" loading="lazy">
            <% else %>
                <span class="brand-card__monogram" aria-hidden="true">$Title.LimitCharacters(1, '')</span>
            <% end_if %>
        </span>
        <span class="brand-card__body">
            <span class="brand-card__name">$Title.XML</span>
            <% if $Products.Count %>
                <span class="brand-card__count"><%t SilverShop\Storefront.BrandProductCount '{count} product|{count} products' count=$Products.Count %></span>
            <% end_if %>
        </span>
    </a>
</li>
