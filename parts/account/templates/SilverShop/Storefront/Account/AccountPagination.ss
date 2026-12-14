<%-- Previous and next page of orders. Scope: $SilverShopAccount. --%>
<% with $Pages %><% if $MoreThanOnePage %>
    <nav class="silvershop-account-pages" aria-label="<%t SilverShop\Storefront.Pagination "Pagination" %>">
        <% if $NotFirstPage %><a class="silvershop-ui-button silvershop-account-pages__step" href="$PrevLink" rel="prev"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <%t SilverShop\Storefront.Previous "Previous" %></a><% end_if %>
        <span class="silvershop-account-pages__current"><%t SilverShop\Storefront.AccountPageOf "Page {page} of {pages}" page=$CurrentPage pages=$TotalPages %></span>
        <% if $NotLastPage %><a class="silvershop-ui-button silvershop-account-pages__step" href="$NextLink" rel="next"><%t SilverShop\Storefront.Next "Next" %> <% include SilverShop/Storefront/Icon Name='chevron-right' %></a><% end_if %>
    </nav>
<% end_if %><% end_with %>
