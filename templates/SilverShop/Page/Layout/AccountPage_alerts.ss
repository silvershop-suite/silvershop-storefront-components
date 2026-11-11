<%-- "My alerts" account section (silvershop/stock-alerts). Rendered by the module's `alerts`
     AccountPageController action, so this template is only reached when the module is installed. Lists the
     member's back-in-stock and price-drop alerts; remove is the alert's own one-click tokenised unsubscribe.
     Styled to the design's #alerts section. Owner: account (F). --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>
</div>

<div class="container account">

    <% include SilverShop\Includes\AccountNavigation %>

    <div class="silvershop-account silvershop-account--alerts">

        <section class="account-section" id="alerts" aria-labelledby="alerts-title">
            <div class="account-section__head">
                <div>
                    <span class="eyebrow"><%t SilverShop\Storefront.Notifications 'Notifications' %></span>
                    <h1 class="silvershop-account__title" id="alerts-title"><%t SilverShop\Storefront.StockPriceAlerts 'Stock &amp; price alerts' %></h1>
                </div>
            </div>

            <% if $MemberStockAlerts %>
                <ul class="alert-list">
                    <% loop $MemberStockAlerts %>
                        <li class="alert-row">
                            <% if $Product && $Product.Image %>
                                <img class="alert-row__media" src="$Product.Image.Fill(96,96).URL" alt="" width="48" height="48">
                            <% else %>
                                <span class="media media--1"><svg class="media__art" aria-hidden="true" focusable="false"><use href="#i-box"/></svg></span>
                            <% end_if %>
                            <div class="alert-row__body">
                                <h3 class="alert-row__title"><% if $BuyableLink %><a href="$BuyableLink">$BuyableSummary.XML</a><% else %>$BuyableSummary.XML<% end_if %></h3>
                                <div class="alert-row__meta">
                                    <% if $isPriceDrop %>
                                        <span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-tag"/></svg> <%t SilverShop\Storefront.AlertPriceDropBelow 'Price drop below' %> <strong>$SubscribedPrice.Nice</strong></span>
                                    <% else %>
                                        <span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bell"/></svg> $TypeNice</span>
                                    <% end_if %>
                                    <span class="badge badge--status<% if $Status == 'Notified' %> badge--status-complete<% else_if $isPriceDrop %> badge--status-paid<% else %> badge--status-processing<% end_if %>">$StatusNice</span>
                                    <% if $Status == 'Notified' && $NotifiedAt %><span>$NotifiedAt.Nice</span><% else %><span>$Created.Nice</span><% end_if %>
                                    <span class="alert-row__email">$DisplayEmail</span>
                                </div>
                            </div>
                            <div class="alert-row__actions">
                                <a class="icon-btn" href="$UnsubscribeLink" aria-label="<%t SilverShop\Storefront.RemoveAlertNamed 'Remove alert for {title}' title=$BuyableSummary.ATT %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-trash"/></svg></a>
                            </div>
                        </li>
                    <% end_loop %>
                </ul>
            <% else %>
                <p class="silvershop-message silvershop-message--warning"><%t SilverShop\Storefront.NoAlerts 'You have no active stock or price alerts.' %></p>
            <% end_if %>
        </section>

    </div>
</div>
