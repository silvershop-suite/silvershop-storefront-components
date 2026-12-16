<%-- The customer's stock and price alerts (silvershop-suite/stock-alerts), with the module's own data and links: a card
     each with the product's photo and name, what the alert is for, where it stands and since when, and removing it.
     Scope: the account page, as the module's alerts action left it. --%>
<% if $MemberStockAlerts %>
    <ul class="silvershop-account-alerts" role="list">
        <% loop $MemberStockAlerts %>
            <li class="silvershop-account-alert">
                <span class="silvershop-account-alert__media"><% if $Product.Image.exists %><img src="$Product.Image.Fill(128,128).URL" alt="" width="64" height="64" loading="lazy"><% else %><% include SilverShop/Storefront/Icon Name='box' %><% end_if %></span>
                <div class="silvershop-account-alert__body">
                    <h2 class="silvershop-account-alert__title"><% if $BuyableLink %><a href="$BuyableLink">$BuyableSummary</a><% else %>$BuyableSummary<% end_if %></h2>
                    <div class="silvershop-account-alert__facts">
                        <span class="silvershop-account-alert__type"><% if $isPriceDrop %><% include SilverShop/Storefront/Icon Name='tag' %><% else %><% include SilverShop/Storefront/Icon Name='bell' %><% end_if %> $TypeNice<% if $isPriceDrop && $SubscribedPrice %>, <%t SilverShop\StockAlerts.AccountDropBelow "below {price}" price=$SubscribedPrice.Nice %><% end_if %></span>
                        <span class="silvershop-account-status <% if $Status == 'Notified' %>silvershop-account-status--good<% else_if $Status == 'Pending' %>silvershop-account-status--act<% else %>silvershop-account-status--wait<% end_if %>">$StatusNice</span>
                        <span class="silvershop-account-alert__date"><% if $Status == 'Notified' && $NotifiedAt %>$NotifiedAt.Date<% else %>$Created.Date<% end_if %></span>
                    </div>
                </div>
                <a class="silvershop-account-alert__remove" href="$UnsubscribeLink" title="<%t SilverShop\StockAlerts.AccountRemove "Remove" %>"><% include SilverShop/Storefront/Icon Name='trash' %><span class="silvershop-ui-hidden-text"><%t SilverShop\StockAlerts.AccountRemove "Remove" %>: $BuyableSummary</span></a>
            </li>
        <% end_loop %>
    </ul>
<% else %>
    <p class="silvershop-account__intro"><%t SilverShop\StockAlerts.AccountEmpty "You have no active stock or price alerts." %></p>
<% end_if %>
