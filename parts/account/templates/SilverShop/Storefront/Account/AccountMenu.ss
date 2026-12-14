<%-- The account's menu: the part's pages, those of modules, then logging out. Beside the page when there is room, above
     it when not. Scope: $SilverShopAccount. --%>
<nav class="silvershop-account-menu" aria-label="<%t SilverShop\Storefront.AccountMenu "Account" %>">
    <ul class="silvershop-account-menu__list" role="list">
        <% loop $Menu %>
            <li class="silvershop-account-menu__item"><a class="silvershop-account-menu__link" href="$Link"<% if $IsCurrent %> aria-current="page"<% end_if %>>$Title</a></li>
        <% end_loop %>
        <li class="silvershop-account-menu__item silvershop-account-menu__item--logout"><a class="silvershop-account-menu__link" href="$LogoutLink"><%t SilverShop\Storefront.AccountLogout "Log out" %></a></li>
    </ul>
</nav>
