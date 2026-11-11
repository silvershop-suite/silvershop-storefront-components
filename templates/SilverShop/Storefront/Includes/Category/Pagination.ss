<%-- PLP pagination, from the category's paginated $Products. Design .pagination markup.
     Scope: the category page. --%>
<% if $Products.MoreThanOnePage %>
<nav class="pagination" aria-label="<%t SilverShop\Storefront.Pagination "Pagination" %>">
    <% if $Products.NotFirstPage %>
        <a class="pagination__prev" href="$Products.PrevLink"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.Previous "Previous" %></a>
    <% else %>
        <span class="pagination__prev" aria-disabled="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.Previous "Previous" %></span>
    <% end_if %>
    <% loop $Products.PaginationSummary(4) %>
        <% if $CurrentBool %>
            <a class="pagination__page" aria-current="page" href="$Link">$PageNum</a>
        <% else_if $Link %>
            <a class="pagination__page" href="$Link">$PageNum</a>
        <% else %>
            <span class="pagination__ellipsis" aria-hidden="true">&hellip;</span>
        <% end_if %>
    <% end_loop %>
    <% if $Products.NotLastPage %>
        <a class="pagination__next" href="$Products.NextLink"><%t SilverShop\Storefront.Next "Next" %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-right"/></svg></a>
    <% end_if %>
</nav>
<% end_if %>
