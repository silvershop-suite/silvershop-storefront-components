<%-- Page numbers. Scope: the category page. --%>
<% if $SilverShopCategory.Pages %>
    <nav class="silvershop-category-pages" aria-label="<%t SilverShop\Storefront.Pagination "Pagination" %>" data-silvershop-category-pages>
        <% if $SilverShopCategory.PreviousLink %><a class="silvershop-category-pages__step" href="$SilverShopCategory.PreviousLink" rel="prev"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <span class="silvershop-category-pages__text"><%t SilverShop\Storefront.Previous "Previous" %></span></a><% else %><span class="silvershop-category-pages__step silvershop-category-pages__step--off" aria-hidden="true"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <span class="silvershop-category-pages__text"><%t SilverShop\Storefront.Previous "Previous" %></span></span><% end_if %>
        <ol class="silvershop-category-pages__list" role="list">
            <% loop $SilverShopCategory.Pages %>
                <li class="silvershop-category-pages__item"><% if $Link %><a class="silvershop-category-pages__link" href="$Link" aria-label="<%t SilverShop\Storefront.PageNumber "Page {number}" number=$Number %>"<% if $IsCurrent %> aria-current="page"<% end_if %>>$Number</a><% else %><span class="silvershop-category-pages__gap" aria-hidden="true">&hellip;</span><% end_if %></li>
            <% end_loop %>
        </ol>
        <% if $SilverShopCategory.NextLink %><a class="silvershop-category-pages__step" href="$SilverShopCategory.NextLink" rel="next"><span class="silvershop-category-pages__text"><%t SilverShop\Storefront.Next "Next" %></span> <% include SilverShop/Storefront/Icon Name='chevron-right' %></a><% else %><span class="silvershop-category-pages__step silvershop-category-pages__step--off" aria-hidden="true"><span class="silvershop-category-pages__text"><%t SilverShop\Storefront.Next "Next" %></span> <% include SilverShop/Storefront/Icon Name='chevron-right' %></span><% end_if %>
    </nav>
<% end_if %>
