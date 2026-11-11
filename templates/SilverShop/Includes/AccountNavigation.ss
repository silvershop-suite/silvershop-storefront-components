<%-- Storefront override of silvershop/core AccountNavigation.ss.
     Sidebar account nav + member card, styled to the approved design.
     Scope: AccountPageController. Guarded links appear only when the matching
     module is installed (wishlist / downloads / newsletter). Owner: account (F). --%>
<nav class="silvershop-account-nav" aria-label="<%t SilverShop\Page\AccountPage.Title 'My Account' %>">
    <div class="silvershop-account-nav__menu">
        <h2 class="silvershop-account-nav__title"><%t SilverShop\Page\AccountPage.Title 'My Account' %></h2>
        <ul class="silvershop-account-nav__list">
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="$Link"<% if $Action == 'index' %> aria-current="page"<% end_if %>>
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-grid"/></svg><%t SilverShop\Storefront.Dashboard 'Dashboard' %>
                </a>
            </li>
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="{$Link}#orders">
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-box"/></svg><%t SilverShop\Page\AccountPage.PastOrders 'Past Orders' %>
                    <% if $CurrentMember.PastOrders %><span class="badge silvershop-account-nav__badge">{$CurrentMember.PastOrders.Count}</span><% end_if %>
                </a>
            </li>
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="{$Link('addressbook')}"<% if $Action == 'addressbook' %> aria-current="page"<% end_if %>>
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-map-pin"/></svg><%t SilverShop\Page\AccountPage.AddressBook 'Address Book' %>
                </a>
            </li>
            <% if $CurrentMember.AvailableDownloads %>
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="{$Link}#downloads">
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-download"/></svg><%t SilverShop\Storefront.Downloads 'Downloads' %>
                    <span class="badge silvershop-account-nav__badge">{$CurrentMember.AvailableDownloads.Count}</span>
                </a>
            </li>
            <% end_if %>
            <% if $WishlistLink %>
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="$WishlistLink"<% if $Action == 'wishlist' %> aria-current="page"<% end_if %>>
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-heart"/></svg><%t SilverShop\Storefront.Wishlist 'Wishlist' %>
                    <% if $CurrentMember.Wishlist.Items %><span class="badge silvershop-account-nav__badge">{$CurrentMember.Wishlist.Items.Count}</span><% end_if %>
                </a>
            </li>
            <% end_if %>
            <% if $StockAlertsAccountLink %>
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="$StockAlertsAccountLink"<% if $Action == 'alerts' %> aria-current="page"<% end_if %>>
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-bell"/></svg><%t SilverShop\Storefront.MyAlerts 'My alerts' %>
                    <% if $HasStockAlerts %><span class="badge silvershop-account-nav__badge">{$MemberStockAlerts.Count}</span><% end_if %>
                </a>
            </li>
            <% end_if %>
            <% if $CurrentMember.hasMethod('NewsletterSubscription') %>
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="{$Link('newsletter')}"<% if $Action == 'newsletter' %> aria-current="page"<% end_if %>>
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-mail"/></svg><%t SilverShop\Storefront.EmailPreferences 'Email preferences' %>
                </a>
            </li>
            <% end_if %>
            <li class="silvershop-account-nav__item">
                <a class="silvershop-account-nav__link" href="{$Link('editprofile')}"<% if $Action == 'editprofile' %> aria-current="page"<% end_if %>>
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-settings"/></svg><%t SilverShop\Storefront.ProfileSettings 'Profile &amp; settings' %>
                </a>
            </li>
            <li class="silvershop-account-nav__item silvershop-account-nav__item--logout">
                <a class="silvershop-account-nav__link" href="Security/logout?SecurityID=$SecurityID">
                    <svg class="icon silvershop-account-nav__icon" aria-hidden="true" focusable="false"><use href="#i-log-out"/></svg><%t SilverShop\Page\AccountPage.LogOut 'Log Out' %>
                </a>
            </li>
        </ul>
    </div>
    <div class="silvershop-account-nav__member">
        <% with $CurrentMember %>
            <dl class="silvershop-account-nav__member-details">
                <dt class="silvershop-account-nav__member-label"><%t SilverShop\Storefront.MemberName 'Name' %></dt>
                <dd class="silvershop-account-nav__member-value">$Name</dd>

                <dt class="silvershop-account-nav__member-label"><%t SilverShop\Storefront.MemberEmail 'Email' %></dt>
                <dd class="silvershop-account-nav__member-value">$Email</dd>

                <dt class="silvershop-account-nav__member-label"><%t SilverShop\Storefront.MemberSince 'Since' %></dt>
                <dd class="silvershop-account-nav__member-value">$Created.Format('LLLL y')</dd>

                <dt class="silvershop-account-nav__member-label"><%t SilverShop\Storefront.MemberOrders 'Orders' %></dt>
                <dd class="silvershop-account-nav__member-value"><% if $PastOrders %>{$PastOrders.Count}<% else %>0<% end_if %></dd>
            </dl>
        <% end_with %>
    </div>
</nav>
