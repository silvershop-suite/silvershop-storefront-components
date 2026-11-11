<%-- Shared breadcrumb (PDP + PLP). Built from the page's ancestry
     ($BreadcrumbItems includes the current page as the last, unlinked item),
     prefixed with a Home link to the site root. Markup matches the design's
     .breadcrumb so every skin styles it. --%>
<% if $BreadcrumbItems %>
<nav class="breadcrumb" aria-label="<%t SilverShop\Storefront.Breadcrumb "Breadcrumb" %>">
    <ol>
        <li><a href="$BaseHref"><%t SilverShop\Storefront.Home "Home" %></a></li>
        <% loop $BreadcrumbItems %>
            <% if $Last %>
                <li><span aria-current="page">$MenuTitle.XML</span></li>
            <% else %>
                <li><a href="$Link">$MenuTitle.XML</a></li>
            <% end_if %>
        <% end_loop %>
    </ol>
</nav>
<% end_if %>
