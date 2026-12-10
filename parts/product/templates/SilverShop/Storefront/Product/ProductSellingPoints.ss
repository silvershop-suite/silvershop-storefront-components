<%-- The shop's own selling points for the product page (silvershop-suite/usp), as filled in there. Scope: the product page. --%>
<% if $USPs('pdp') %>
    <ul class="silvershop-product-points" role="list">
        <% loop $USPs('pdp') %>
            <li class="silvershop-product-points__item">
                <span class="silvershop-product-points__icon" aria-hidden="true"><% if $Icon.exists %><img src="$Icon.URL" alt="" loading="lazy"><% else_if $IconSVG %>$IconSVG<% else %><% include SilverShop/Storefront/Icon Name='check' %><% end_if %></span>
                <span class="silvershop-product-points__text">
                    <% if $LinkURL %><a class="silvershop-product-points__link" href="$LinkURL.ATT"<% if $OpenInNew %> target="_blank" rel="noopener"<% end_if %>>$Title</a><% else %>$Title<% end_if %>
                    <% if $Text %><span class="silvershop-product-points__more">$Text</span><% end_if %>
                </span>
            </li>
        <% end_loop %>
    </ul>
<% end_if %>
