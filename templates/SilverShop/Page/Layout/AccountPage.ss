<%-- Storefront override of silvershop/core AccountPage.ss (the account dashboard
     + order history). Wraps the shared account shell: breadcrumb, sidebar nav,
     then the dashboard (greeting, latest-order card, quick links), the editor's
     page content (if any), order history, and a guarded downloads section.
     Owner: account (F). --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>
</div>

<div class="container account">

    <% include SilverShop\Includes\AccountNavigation %>

    <div class="silvershop-account">

        <%-- Dashboard --%>
        <section class="account-section" id="dashboard" aria-labelledby="dash-title">
            <div class="dash-greeting">
                <h1 id="dash-title"><% with $Member %><%t SilverShop\Storefront.Greeting "Welcome back, {Name}" Name=$FirstName %><% end_with %></h1>
                <% if $Content %>
                    <div class="silvershop-account__content prose">$Content</div>
                <% else %>
                    <p><%t SilverShop\Storefront.DashboardIntro "Your orders, addresses and settings, all in one place." %></p>
                <% end_if %>
            </div>

            <div class="dash-grid">
                <% with $Member %>
                    <% if $PastOrders %>
                        <% with $PastOrders.Sort('Created DESC').First %>
                        <article class="panel order-card" aria-labelledby="latest-title">
                            <div class="order-card__head">
                                <h2 class="order-card__ref" id="latest-title"><%t SilverShop\Model\Order.db_Reference 'Reference' %> $Reference <span>· $Created.Nice</span></h2>
                                <span class="badge badge--status badge--status-$DisplayStatus">$StatusI18N</span>
                            </div>
                            <% include SilverShop/Storefront/Includes/Account/OrderTimeline %>
                            <div class="order-card__items">
                                <% loop $Items.Limit(4) %>
                                    <span class="order-card__thumb">
                                        <% if $Image %><img src="$Image.Fill(96,96).URL" alt="" width="48" height="48" loading="lazy"><% else %><span class="media media--1" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span><% end_if %>
                                    </span>
                                <% end_loop %>
                                <span class="order-card__more">{$Items.Quantity} <%t SilverShop\Model\Order.has_many_Items 'Items' %></span>
                            </div>
                            <p class="order-card__eta"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-box"/></svg><span><%t SilverShop\Model\Order.Total 'Total' %> <strong>$Total.Nice</strong></span></p>
                            <div class="order-card__actions"><a class="btn btn--sm" href="$Link"><%t SilverShop\Generic.View 'View' %></a></div>
                        </article>
                        <% end_with %>
                    <% else %>
                        <article class="panel order-card">
                            <p class="order-card__eta"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-box"/></svg><span><%t SilverShop\Page\AccountPage.NoPastOrders 'No past orders found.' %></span></p>
                        </article>
                    <% end_if %>
                <% end_with %>

                <div class="quick-links" aria-label="<%t SilverShop\Storefront.QuickLinks 'Quick links' %>">
                    <a class="quick-link" href="{$Link}#orders"><span class="quick-link__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-box"/></svg></span><span><strong><%t SilverShop\Page\AccountPage.PastOrders 'Past Orders' %></strong><span>{$Member.PastOrders.Count}</span></span></a>
                    <a class="quick-link" href="{$Link('addressbook')}"><span class="quick-link__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-map-pin"/></svg></span><span><strong><%t SilverShop\Page\AccountPage.AddressBook 'Address Book' %></strong><span>{$CurrentMember.AddressBook.Count}</span></span></a>
                    <% if $CurrentMember.AvailableDownloads %>
                    <a class="quick-link" href="{$Link}#downloads"><span class="quick-link__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-download"/></svg></span><span><strong><%t SilverShop\Storefront.Downloads 'Downloads' %></strong><span>{$CurrentMember.AvailableDownloads.Count}</span></span></a>
                    <% end_if %>
                    <% if $WishlistLink %>
                    <a class="quick-link" href="$WishlistLink"><span class="quick-link__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-heart"/></svg></span><span><strong><%t SilverShop\Storefront.Wishlist 'Wishlist' %></strong><span>{$CurrentMember.Wishlist.Items.Count}</span></span></a>
                    <% end_if %>
                    <a class="quick-link" href="{$Link('editprofile')}"><span class="quick-link__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-settings"/></svg></span><span><strong><%t SilverShop\Storefront.ProfileSettings 'Profile &amp; settings' %></strong><span><%t SilverShop\Storefront.ProfileHint 'Details &amp; password' %></span></span></a>
                </div>
            </div>
        </section>

        <%-- Order history --%>
        <section class="account-section" id="orders" aria-labelledby="orders-title">
            <div class="account-section__head">
                <div><span class="eyebrow"><%t SilverShop\Storefront.Orders 'Orders' %></span><h2 class="silvershop-account__title" id="orders-title"><%t SilverShop\Page\AccountPage.PastOrders 'Past Orders' %></h2></div>
            </div>
            <% with $Member %>
                <% if $PastOrders %>
                    <% include SilverShop\Includes\OrderHistory %>
                <% else %>
                    <p class="silvershop-message silvershop-message--warning"><%t SilverShop\Page\AccountPage.NoPastOrders 'No past orders found.' %></p>
                <% end_if %>
            <% end_with %>
        </section>

        <%-- Downloads (silvershop/downloads — guarded) --%>
        <% if $CurrentMember.AvailableDownloads %>
        <section class="account-section" id="downloads" aria-labelledby="downloads-title">
            <div class="account-section__head">
                <div><span class="eyebrow"><%t SilverShop\Storefront.DigitalProducts 'Digital products' %></span><h2 class="silvershop-account__title" id="downloads-title"><%t SilverShop\Storefront.Downloads 'Downloads' %></h2></div>
            </div>
            <ul class="download-list">
                <% loop $CurrentMember.AvailableDownloads %>
                <li class="download<% if not $canDownloadFile %> download--expired<% end_if %>">
                    <span class="download__type" aria-hidden="true">$File.Extension</span>
                    <div>
                        <h3 class="download__title">$Title</h3>
                        <div class="download__meta">
                            <% if $File.Name %><span>$File.Name</span><% end_if %>
                            <% if $File.Size %><span>$File.Size</span><% end_if %>
                        </div>
                    </div>
                    <div class="download__action">
                        <% if $canDownloadFile %>
                            <a class="btn btn--secondary btn--sm" href="$DownloadLink"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-download"/></svg> <%t SilverShop\Storefront.Download 'Download' %></a>
                        <% else %>
                            <span class="badge badge--soldout"><%t SilverShop\Storefront.DownloadUnavailable 'Unavailable' %></span>
                        <% end_if %>
                    </div>
                </li>
                <% end_loop %>
            </ul>
        </section>
        <% end_if %>

    </div>
</div>
