<%-- silvershop/storefront — failed / cancelled / error / already-paid payment page with in-place retry
     (overrides the silvershop/order-confirmation module default). State booleans
     ($IsFailed/$IsCancelled/$IsError/$IsAlreadyPaid) come from ConfirmationControllerExtension::failed(). --%>
<div class="container confirm confirm--$ConfirmationState">
    <div class="pay-retry">

        <header class="confirm-hero confirm-hero--compact">
            <span class="confirm-hero__icon" aria-hidden="true">
                <svg class="icon" focusable="false"><use href="#i-<% if $IsAlreadyPaid %>check-circle<% else_if $IsError %>alert<% else %>x-circle<% end_if %>"/></svg>
            </span>
            <div class="confirm-hero__body">
                <% if $IsAlreadyPaid %>
                    <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.AlreadyPaidHeading 'This order is already paid' %></h1>
                    <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.AlreadyPaidText 'Good news — this order has already been paid, so there is nothing more to do. You will not be charged again.' %></p>
                <% else_if $IsCancelled %>
                    <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.CancelledHeading 'You cancelled the payment' %></h1>
                    <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.CancelledFailedText 'Nothing has been charged and your order is saved exactly as you left it. You can complete your payment below.' %></p>
                <% else_if $IsError %>
                    <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.ErrorHeading "We couldn't confirm your payment" %></h1>
                    <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.ErrorText 'If your bank shows the payment as completed, please do not pay again — contact us with your order reference and we will check.' %></p>
                <% else %>
                    <h1 class="confirm-hero__title"><%t SilverShop\OrderConfirmation.FailedHeading 'Your payment did not go through' %></h1>
                    <p class="lede confirm-hero__lede"><%t SilverShop\OrderConfirmation.FailedPageText 'Nothing has been charged. You can try again or choose another payment method below.' %></p>
                <% end_if %>
                <div class="order-detail__meta confirm-hero__meta">
                    <span><%t SilverShop\OrderConfirmation.OrderReference 'Order reference' %> <strong>$Order.Reference</strong></span>
                    <span><%t SilverShop\OrderConfirmation.Total 'Total' %> <strong>$Order.Total.Nice</strong></span>
                </div>
                <% if $IsAlreadyPaid %>
                    <div class="confirm-hero__actions">
                        <a class="btn" href="$Order.ConfirmationLink"><%t SilverShop\OrderConfirmation.ViewConfirmation 'View your order confirmation' %></a>
                        <a class="btn btn--secondary" href="$BaseHref"><%t SilverShop\OrderConfirmation.BackToShop 'Back to the shop' %></a>
                    </div>
                <% end_if %>
            </div>
        </header>

        <% if not $IsAlreadyPaid %>
            <% if $PaymentErrorMessage %>
                <div class="notice notice--warning"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-alert"/></svg> <span>$PaymentErrorMessage</span></div>
            <% end_if %>

            <section class="panel confirm__summary">
                <div class="order-summary__head"><h2 class="panel__title order-summary__title"><%t SilverShop\OrderConfirmation.YourOrder 'Your order' %></h2></div>
                <div class="silvershop-typography"><% with $Order %><% include SilverShop\Model\Order_Content %><% end_with %></div>
            </section>

            <section class="panel">
                <div class="pay-retry__section">
                    <% if $ActionsForm %>
                        <p class="pay-retry__hint"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-shield"/></svg> <span><%t SilverShop\OrderConfirmation.NoDoubleCharge "We check for an existing successful payment first — you can't be charged twice." %></span></p>
                        $ActionsForm
                    <% else %>
                        <p class="pay-retry__hint"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-info"/></svg> <span><%t SilverShop\OrderConfirmation.NoRetryAvailable 'To complete this payment, please contact us with your order reference.' %></span></p>
                    <% end_if %>
                </div>
                <div class="pay-retry__alt">
                    <p><a href="$BaseHref"><%t SilverShop\OrderConfirmation.BackToShop 'Back to the shop' %></a></p>
                </div>
            </section>
        <% end_if %>

        <section class="panel panel--tint pay-retry__help">
            <h2 class="panel__title"><%t SilverShop\OrderConfirmation.NeedHelpHeading 'Need help?' %></h2>
            <p class="pay-retry__hint"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chat"/></svg> <span><%t SilverShop\OrderConfirmation.NeedHelp 'Need a hand? Contact us with your order reference and we can see the payment attempts on our side.' %></span></p>
        </section>
    </div>
</div>
