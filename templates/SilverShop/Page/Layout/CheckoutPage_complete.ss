<%-- silvershop/storefront — unified post-payment confirmation (overrides the silvershop/order-confirmation
     module default). One status-aware page (success / pending / failed / cancelled) in the full site shell.
     Data-driven from $Order; state booleans ($IsSuccess/$IsPending/$IsFailed/$IsCancelled) + $ConfirmationState
     come from the module's ConfirmationControllerExtension::complete() action. --%>
<div class="container confirm confirm--$ConfirmationState">

    <header class="confirm-hero<% if $IsFailed || $IsCancelled %> confirm-hero--compact<% end_if %>">
        <span class="confirm-hero__icon" aria-hidden="true">
            <svg class="icon" focusable="false"><use href="#i-<% if $IsSuccess %>check-circle<% else_if $IsPending %>clock<% else %>x-circle<% end_if %>"/></svg>
        </span>
        <div class="confirm-hero__body">
            <% if $IsSuccess %>
                <span class="eyebrow"><%t SilverShop\OrderConfirmation.YourOrder 'Your order' %></span>
                <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.ThankYouHeading 'Thank you for your order' %></h1>
                <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.ThankYouLede 'Your order is confirmed. A confirmation has been e-mailed to {email}.' email=$Order.LatestEmail %></p>
            <% else_if $IsPending %>
                <span class="eyebrow"><%t SilverShop\OrderConfirmation.YourOrder 'Your order' %></span>
                <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.PendingHeading "We're confirming your payment" %></h1>
                <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.PendingLede "Your order is placed and we're waiting for your bank to confirm the payment. There is nothing you need to do — it is safe to close this page. We'll e-mail {email} the moment it's confirmed." email=$Order.LatestEmail %></p>
            <% else_if $IsCancelled %>
                <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.CancelledHeading 'You cancelled the payment' %></h1>
                <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.CancelledLede 'Nothing has been charged and your order is saved.' %></p>
            <% else %>
                <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.FailedHeading 'Your payment did not go through' %></h1>
                <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.FailedLede 'Nothing has been charged. Your order is saved so you can try again.' %></p>
            <% end_if %>

            <div class="order-detail__meta confirm-hero__meta">
                <span><%t SilverShop\OrderConfirmation.OrderReference 'Order reference' %> <strong>$Order.Reference</strong></span>
                <% if $Order.Placed %><span><%t SilverShop\OrderConfirmation.Placed 'Placed' %> <strong>$Order.Placed.Nice</strong></span><% end_if %>
                <span><%t SilverShop\OrderConfirmation.Total 'Total' %> <strong>$Order.Total.Nice</strong></span>
                <span class="badge badge--status badge--status-$Order.DisplayStatus">$Order.StatusI18N</span>
            </div>

            <div class="confirm-hero__actions">
                <% if $IsFailed || $IsCancelled %>
                    <a class="btn" href="$Order.FailedLink"><%t SilverShop\OrderConfirmation.TryAgain 'Try again or choose another method' %></a>
                <% end_if %>
                <a class="btn<% if $IsFailed || $IsCancelled %> btn--secondary<% end_if %>" href="$BaseHref"><%t SilverShop\OrderConfirmation.ContinueShopping 'Continue shopping' %></a>
                <% if $CurrentMember %><a class="btn btn--secondary" href="account/"><%t SilverShop\OrderConfirmation.ViewInAccount 'View in your account' %></a><% end_if %>
            </div>
        </div>
    </header>

    <% if $IsSuccess && $PurchaseComplete %>
        <div class="confirm__cms silvershop-typography">$PurchaseComplete</div>
    <% end_if %>

    <% if $IsPending %>
        <div class="notice notice--info pp-status" role="status" aria-live="polite"
             data-oc-poll="$Order.StatusLink"
             data-oc-success="$Order.ConfirmationLink"
             data-oc-failed="$Order.FailedLink"
             data-oc-timeout-text="<%t SilverShop\OrderConfirmation.PendingTimeout 'This is taking longer than expected. You can safely close this page — we will e-mail you as soon as your payment is confirmed.' %>">
            <span class="pp-status__dot" aria-hidden="true"></span>
            <span class="pp-status__meta" data-oc-status-text><%t SilverShop\OrderConfirmation.PendingStatus 'Waiting for confirmation. This page re-checks automatically.' %></span>
        </div>
        <noscript><meta http-equiv="refresh" content="15"></noscript>
        <script>
        (function () {
            var box = document.querySelector('[data-oc-poll]');
            if (!box || !window.fetch) { return; }
            var pollUrl = box.getAttribute('data-oc-poll');
            var successUrl = box.getAttribute('data-oc-success');
            var failedUrl = box.getAttribute('data-oc-failed');
            var textEl = box.querySelector('[data-oc-status-text]') || box;
            var timeoutText = box.getAttribute('data-oc-timeout-text');
            var tries = 0, max = 40, every = 6000;
            function tick() {
                tries++;
                fetch(pollUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (d && (d.paid || d.state === 'success')) { window.location = d.redirect || successUrl; return; }
                        if (d && (d.state === 'failed' || d.state === 'cancelled')) { window.location = failedUrl; return; }
                        if (tries >= max) { if (textEl) { textEl.textContent = timeoutText; } return; }
                        setTimeout(tick, every);
                    })
                    .catch(function () { if (tries < max) { setTimeout(tick, every); } });
            }
            setTimeout(tick, every);
        })();
        </script>
    <% end_if %>

    <% if $IsFailed || $IsCancelled %>
        <% if $PaymentErrorMessage %>
            <div class="notice notice--warning confirm__reason"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-alert"/></svg> <span>$PaymentErrorMessage</span></div>
        <% end_if %>
    <% end_if %>

    <% if $IsSuccess || $IsPending %>
        <section class="panel confirm__progress">
            <% with $Order %><% include SilverShop/Storefront/Includes/Account/OrderTimeline %><% end_with %>
        </section>
    <% end_if %>

    <div class="order-detail__grid confirm__grid">
        <div class="confirm__main">
            <section class="panel confirm__summary">
                <div class="order-summary__head">
                    <h2 class="panel__title order-summary__title"><%t SilverShop\OrderConfirmation.YourOrder 'Your order' %></h2>
                </div>
                <div class="silvershop-typography"><% with $Order %><% include SilverShop\Model\Order_Content %><% end_with %></div>
                <%-- Personalised lines (silvershop-suite/personalisation), through order-confirmation 1.2+; skipped on older versions. --%>
                <% with $Order %><% if $ModuleExists('silvershop-suite/order-confirmation') && $ConfirmationPersonalisedLines %><% include SilverShop\OrderConfirmation\Includes\PersonalisedLines %><% end_if %><% end_with %>
            </section>
            <% if $IsSuccess || $IsPending %>
                <% include SilverShop\OrderConfirmation\Includes\WhatsNext %>
            <% end_if %>
        </div>

        <aside class="order-detail__aside">
            <% if $IsSuccess || $IsPending %>
                <section class="panel">
                    <h2 class="panel__title"><%t SilverShop\OrderConfirmation.Delivery 'Delivery' %></h2>
                    <p class="delivery-line"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"/></svg> <span><%t SilverShop\OrderConfirmation.DeliveryNote 'We will send your order to the address below.' %></span></p>
                    <%-- The chosen delivery or pick-up time and the gift options (delivery-scheduling, gift-wrap), through
                         order-confirmation 1.2+; skipped on older versions. --%>
                    <% with $Order %><% if $ModuleExists('silvershop-suite/order-confirmation') && $ConfirmationDeliveryWindow %><% include SilverShop\OrderConfirmation\Includes\DeliveryWindow %><% end_if %><% end_with %>
                    <div class="silvershop-typography"><% with $Order %><% include SilverShop\Model\Order_Address %><% end_with %></div>
                    <% with $Order %><% if $ModuleExists('silvershop-suite/order-confirmation') && $ConfirmationHasGift %><% include SilverShop\OrderConfirmation\Includes\GiftOptions %><% end_if %><% end_with %>
                </section>
            <% end_if %>
            <section class="panel">
                <div class="payment-row">
                    <h2 class="panel__title"><%t SilverShop\OrderConfirmation.Payment 'Payment' %></h2>
                    <span class="badge badge--status badge--status-$Order.DisplayStatus">$Order.StatusI18N</span>
                </div>
                <div class="silvershop-typography"><% with $Order %><% include SilverShop\Model\Order_Payments %><% end_with %></div>
                <% if $IsSuccess && $Order.hasMethod('CustomerInvoices') %>
                    <% loop $Order.CustomerInvoices %>
                        <p><a class="btn btn--secondary btn--sm" href="{$DocumentURL}/pdf"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-download"/></svg> <%t SilverShop\OrderConfirmation.DownloadInvoice 'Download invoice (PDF)' %></a></p>
                    <% end_loop %>
                <% end_if %>
            </section>
            <section class="panel">
                <h2 class="panel__title"><%t SilverShop\OrderConfirmation.NeedHelpHeading 'Need help?' %></h2>
                <ul class="help-links">
                    <li><a href="$BaseHref"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-home"/></svg> <%t SilverShop\OrderConfirmation.ContinueShopping 'Continue shopping' %></a></li>
                    <% if $CurrentMember %><li><a href="account/"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-user"/></svg> <%t SilverShop\OrderConfirmation.ViewInAccount 'View in your account' %></a></li><% end_if %>
                </ul>
            </section>
        </aside>
    </div>

    <% if $IsSuccess && not $CurrentMember && $ModuleExists('silvershop-suite/order-confirmation') %>
        <% include SilverShop\OrderConfirmation\Includes\CreateAccountOffer %>
    <% end_if %>
</div>
