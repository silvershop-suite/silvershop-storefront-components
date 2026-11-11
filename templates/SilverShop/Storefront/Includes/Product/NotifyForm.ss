<%-- Back-in-stock notify form (silvershop/stock-alerts). Rendered inside the out-of-stock buy box when
     $StockAlertsEnabled; the sticky BuyBar's notify button re-uses this same #notify-form (aria-controls).

     Design-fixed hooks (do not rename): .silvershop-stock-alert #notify-form, [data-notify-fields],
     .field__label carrying #i-bell, the .input-group email input, .field__hint, and the success panel
     .notice--success[data-notify-done] with [data-notify-email].

     It is a REAL <form>: no-JS posts to the module (stock-alert/subscribe) and redirects back showing the
     success state ($StockAlertFlash); client/src/js/notify.js enhances it into an inline AJAX submit. --%>
<form class="pdp__notify silvershop-stock-alert" id="notify-form" method="post" action="$StockAlertSubscribeLink"<% if not $StockAlertFlash %> hidden<% end_if %>>
    $StockAlertSecurityField
    <input type="hidden" name="ProductID" value="$StockAlertProductID">
    <input type="hidden" name="VariationID" value="">
    <input type="hidden" name="Source" value="pdp">
    <span class="pdp__notify-hp" aria-hidden="true" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap">
        <label><%t SilverShop\Storefront.NotifyHoneypot "Leave this field empty" %> <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </span>
    <div data-notify-fields<% if $StockAlertFlash.Done %> hidden<% end_if %>>
        <label class="field__label" for="notify-email"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-bell"/></svg> <%t SilverShop\Storefront.NotifyEmailLabel "Email me when {product} is back" product=$Title.XML %></label>
        <div class="input-group"><input class="input" id="notify-email" type="email" name="email" placeholder="you@example.com" autocomplete="email" required value="$StockAlertEmailPrefill"><button class="btn" type="submit"><%t SilverShop\Storefront.NotifyMe "Notify me" %></button></div>
        <p class="field__hint"><%t SilverShop\Storefront.NotifyHint "One email when it's back in stock, nothing else. The link in it unsubscribes you." %></p>
    </div>
    <%-- Pending (guest, double-opt-in not yet clicked): info-blue, NOT the green "done" — nothing is armed yet. --%>
    <div class="notice notice--info" role="status" data-notify-done data-notify-pending<% if not $StockAlertFlash.ShowPending %> hidden<% end_if %>>
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-mail"/></svg>
        <div class="notice__body">
            <p class="notice__title"><%t SilverShop\Storefront.CheckInboxTitle "Check your inbox to confirm" %></p>
            <p><%t SilverShop\Storefront.ConfirmLinkSentTo "We sent a confirmation link to" %> <strong data-notify-email>$StockAlertFlash.Email</strong>. <%t SilverShop\Storefront.NotifyPendingTail "Click it and we'll email you the moment it's back in stock." %></p>
        </div>
    </div>
    <%-- Confirmed (member auto-confirmed): green "we'll let you know". --%>
    <div class="notice notice--success" role="status" data-notify-done<% if not $StockAlertFlash.ShowConfirmed %> hidden<% end_if %>>
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg>
        <div class="notice__body">
            <p class="notice__title" data-notify-title><%t SilverShop\Storefront.NotifyDoneTitle "We'll let you know" %></p>
            <p><%t SilverShop\Storefront.NotifyDoneLead "We'll send one email to" %> <strong data-notify-email>$StockAlertFlash.Email</strong> <%t SilverShop\Storefront.NotifyDoneTail "the moment it's back in stock." %></p>
        </div>
    </div>
</form>
