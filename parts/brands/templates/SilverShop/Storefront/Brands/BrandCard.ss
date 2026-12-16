<%-- One brand in the list: its logo, or its first letter without one, its name and the number of products. Scope: a brand of
     SilverShopBrands. --%>
<a class="silvershop-brand-card" href="$Link">
    <span class="silvershop-brand-card__logo"><% if $Logo %><img src="$Logo.Fit(300,188).URL" alt="" loading="lazy"><% else %><span class="silvershop-brand-card__initial" aria-hidden="true">$Initial</span><% end_if %></span>
    <span class="silvershop-brand-card__body">
        <span class="silvershop-brand-card__name">$Title</span>
        <% if $CountLabel %><span class="silvershop-brand-card__count">$CountLabel</span><% end_if %>
    </span>
</a>
