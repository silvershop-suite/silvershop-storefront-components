<%-- The customer's stock and price alerts (silvershop-suite/stock-alerts), with the module's own data and links.
     Scope: the account page, as the module's alerts action left it. --%>
<% if $MemberStockAlerts %>
    <ul class="silvershop-account-alerts" role="list">
        <% loop $MemberStockAlerts %>
            <li class="silvershop-account-alert">
                <p class="silvershop-account-alert__product"><% if $BuyableLink %><a class="silvershop-ui-link" href="$BuyableLink">$BuyableSummary</a><% else %>$BuyableSummary<% end_if %></p>
                <p class="silvershop-account-alert__state">$TypeNice, $StatusNice<% if $isPriceDrop && $SubscribedPrice %>, <%t SilverShop\StockAlerts.AccountDropBelow "below {price}" price=$SubscribedPrice.Nice %><% end_if %></p>
                <a class="silvershop-ui-link" href="$UnsubscribeLink"><%t SilverShop\StockAlerts.AccountRemove "Remove" %><span class="silvershop-ui-hidden-text">: $BuyableSummary</span></a>
            </li>
        <% end_loop %>
    </ul>
<% else %>
    <p class="silvershop-account__intro"><%t SilverShop\StockAlerts.AccountEmpty "You have no active stock or price alerts." %></p>
<% end_if %>
