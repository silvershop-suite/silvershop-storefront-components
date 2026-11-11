<%-- Price-drop "Watch price" control (silvershop/stock-alerts v2, Type=PriceDrop). Rendered by BuyBox.ss as a
     tertiary row at the FOOT of the in-stock buy box (design §31-34) — a sibling of AddProductForm, never nested,
     in-stock only (OOS keeps the back-in-stock bell). Reuses the back-in-stock .pdp__notify surface, field styling
     and hook grammar; client/src/js/notify.js drives this SECOND form (#watch-price-form).

     Design-fixed hooks: #watch-price, [data-watch], [data-watch-active-ids], [data-watch-toggle],
     [data-watch-active], [data-watch-fields], [data-watch-done]/[data-watch-pending], [data-watch-again],
     [data-watch-remove], [data-watch-price], [data-watch-variant], [data-watch-email], #i-tag.

     A real <form>: no-JS posts to the module (stock-alert/subscribe Type=PriceDrop) and redirects back showing the
     pending (info) or confirmed (success) state via $PriceWatchFlash; notify.js enhances it into an AJAX submit. --%>
<div class="pdp__watch" id="watch-price" data-watch<% if $ActivePriceWatches %> data-watch-active-ids="$ActivePriceWatches"<% end_if %>>
    <p class="watch-price__row"<% if $CurrentPriceWatch %> hidden<% end_if %>>
        <button class="btn btn--soft btn--sm btn--watch" type="button" data-watch-toggle aria-expanded="<% if $PriceWatchFlash %>true<% else %>false<% end_if %>" aria-controls="watch-price-form"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-tag"/></svg> <%t SilverShop\Storefront.WatchPrice "Watch price" %></button>
        <span class="watch-price__hint"><%t SilverShop\Storefront.WatchRestingHint "We'll email you if it drops below" %> <strong data-watch-price>$StockAlertSellingPrice.Nice</strong>.</span>
    </p>

    <p class="watch-price__row watch-price__active" role="status" data-watch-active<% if not $CurrentPriceWatch %> hidden<% end_if %>>
        <span class="badge watch-price__badge"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-tag"/></svg> <%t SilverShop\Storefront.Watching "Watching" %></span>
        <span class="watch-price__hint"><%t SilverShop\Storefront.WatchActiveBelow "below" %> <strong data-watch-price><% if $CurrentPriceWatch %>$CurrentPriceWatch.SubscribedPrice.Nice<% end_if %></strong> &mdash; <span data-watch-variant>$StockAlertSelectedVariantLabel</span></span>
        <a class="btn btn--link btn--sm watch-price__remove" href="<% if $CurrentPriceWatch %>$CurrentPriceWatch.UnsubscribeLink<% end_if %>" data-watch-remove><%t SilverShop\Storefront.StopWatching "Stop watching" %></a>
    </p>

    <form class="pdp__notify watch-price__form silvershop-stock-alert silvershop-stock-alert--price" id="watch-price-form" method="post" action="$StockAlertSubscribeLink"<% if not $PriceWatchFlash %> hidden<% end_if %>>
        $StockAlertSecurityField
        <input type="hidden" name="Type" value="PriceDrop">
        <input type="hidden" name="ProductID" value="$StockAlertProductID">
        <input type="hidden" name="VariationID" value="">
        <input type="hidden" name="Source" value="pdp">
        <span class="pdp__notify-hp" aria-hidden="true" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap">
            <label><%t SilverShop\Storefront.NotifyHoneypot "Leave this field empty" %> <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </span>
        $StockAlertExtraFields
        <% if $CurrentMember %>
            <div data-watch-fields<% if $PriceWatchFlash.Done %> hidden<% end_if %>>
                <p class="watch-price__confirm"><span><%t SilverShop\Storefront.WatchMemberLead "We'll email" %> <strong data-watch-email>$CurrentMember.Email</strong> <%t SilverShop\Storefront.WatchMemberIf "if" %> <span data-watch-variant>$StockAlertSelectedVariantLabel</span> <%t SilverShop\Storefront.WatchDropsBelow "drops below" %> <strong data-watch-price>$StockAlertSellingPrice.Nice</strong>.</span><button class="btn" type="submit" data-watch-confirm><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-tag"/></svg> <%t SilverShop\Storefront.WatchPrice "Watch price" %></button></p>
                <p class="field__error" role="alert" data-watch-error hidden></p>
                <p class="field__hint"><%t SilverShop\Storefront.WatchMemberHint "One email if the price drops, nothing else. Stop any time here or under" %> <a href="$AccountAlertsLink"><%t SilverShop\Storefront.MyAlerts "My alerts" %></a>.</p>
            </div>
        <% else %>
            <div data-watch-fields<% if $PriceWatchFlash.Done %> hidden<% end_if %>>
                <label class="field__label" for="watch-price-email"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-tag"/></svg> <span><%t SilverShop\Storefront.WatchGuestLabel "Email me if" %> <span data-watch-variant>$StockAlertSelectedVariantLabel</span> <%t SilverShop\Storefront.WatchDropsBelow "drops below" %> <strong data-watch-price>$StockAlertSellingPrice.Nice</strong></span></label>
                <div class="input-group"><input class="input" id="watch-price-email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required value="$StockAlertEmailPrefill"><button class="btn" type="submit"><%t SilverShop\Storefront.WatchPrice "Watch price" %></button></div>
                <p class="field__error" id="watch-price-error" role="alert" data-watch-error hidden></p>
                <p class="field__hint"><%t SilverShop\Storefront.WatchGuestHint "You'll get a confirmation link first, then one email if the price drops — nothing else. The link in it unsubscribes you." %></p>
            </div>
        <% end_if %>

        <div class="notice notice--info" role="status" data-watch-done data-watch-pending<% if not $PriceWatchFlash.ShowPending %> hidden<% end_if %>>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-mail"/></svg>
            <div class="notice__body">
                <p class="notice__title"><%t SilverShop\Storefront.CheckInboxTitle "Check your inbox to confirm" %></p>
                <p><%t SilverShop\Storefront.ConfirmLinkSentTo "We sent a confirmation link to" %> <strong data-watch-email>$PriceWatchFlash.Email</strong>. <%t SilverShop\Storefront.WatchPendingTail "Click it and we'll watch this price for you — one email if it drops." %></p>
                <p class="watch-price__links"><button class="btn btn--link" type="button" data-watch-again><%t SilverShop\Storefront.WatchUseAnother "Wrong address? Use another" %></button></p>
            </div>
        </div>

        <div class="notice notice--success" role="status" data-watch-done<% if not $PriceWatchFlash.ShowConfirmed %> hidden<% end_if %>>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg>
            <div class="notice__body">
                <p class="notice__title"><%t SilverShop\Storefront.WatchDoneTitle "You're watching this price" %></p>
                <p><%t SilverShop\Storefront.WatchDoneLead "We'll email" %> <strong data-watch-email>$PriceWatchFlash.Email</strong> <%t SilverShop\Storefront.WatchDoneTail "if the price drops." %></p>
                <p class="watch-price__links"><a href="$AccountAlertsLink"><%t SilverShop\Storefront.MyAlerts "My alerts" %></a></p>
            </div>
        </div>
    </form>
</div>
