<%-- The account's menu: the pages of the account and of modules with their icons and counts, then logging out, and a
     card with the customer. Beside the page when there is room, a row that scrolls above it when not. Scope:
     $SilverShopAccount. --%>
<nav class="silvershop-account-nav" aria-labelledby="silvershop-account-nav-title">
    <div class="silvershop-account-nav__menu">
        <h2 class="silvershop-account-nav__title" id="silvershop-account-nav-title"><%t SilverShop\Page\AccountPage.Title "My Account" %></h2>
        <ul class="silvershop-account-nav__list" role="list">
            <% loop $Menu %>
                <li class="silvershop-account-nav__item">
                    <a class="silvershop-account-nav__link" href="$Link"<% if $IsCurrent %> aria-current="page"<% end_if %>>
                        <% if $Icon %><% include SilverShop/Storefront/Icon Name=$Icon %><% end_if %>
                        <span class="silvershop-account-nav__text">$Title</span>
                        <% if $HasCount %><span class="silvershop-account-nav__badge">$Count</span><% end_if %>
                    </a>
                </li>
            <% end_loop %>
            <li class="silvershop-account-nav__item silvershop-account-nav__item--logout">
                <a class="silvershop-account-nav__link" href="$LogoutLink"><% include SilverShop/Storefront/Icon Name='log-out' %><span class="silvershop-account-nav__text"><%t SilverShop\Page\AccountPage.LogOut "Log Out" %></span></a>
            </li>
        </ul>
    </div>
    <% if $Member %>
        <dl class="silvershop-account-nav__member">
            <dt><%t SilverShop\Storefront.MemberName "Name" %></dt><dd>$Member.Name</dd>
            <dt><%t SilverShop\Storefront.MemberEmail "Email" %></dt><dd>$Member.Email</dd>
            <% if $MemberSince %><dt><%t SilverShop\Storefront.MemberSince "Since" %></dt><dd>$MemberSince</dd><% end_if %>
            <dt><%t SilverShop\Storefront.MemberOrders "Orders" %></dt><dd>$OrderCount</dd>
        </dl>
    <% end_if %>
</nav>
