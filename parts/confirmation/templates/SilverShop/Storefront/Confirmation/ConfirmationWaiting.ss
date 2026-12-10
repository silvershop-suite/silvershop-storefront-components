<%-- While the payment is being confirmed. The script asks the server every few seconds (the data attributes are those of
     silvershop-suite/order-confirmation) and opens the result; without script the page refreshes itself.
     Scope: $SilverShopConfirmation. --%>
<div class="silvershop-ui-message silvershop-confirmation-waiting" role="status" data-oc-poll="$Order.StatusLink" data-oc-success="$Order.ConfirmationLink" data-oc-failed="$Order.FailedLink" data-oc-timeout-text="<%t SilverShop\Storefront.ConfirmationWaitingLong "This takes longer than usual. You can close this page: your order has been placed." %>">
    <span class="silvershop-confirmation-waiting__dot" aria-hidden="true"></span>
    <span data-oc-status-text><%t SilverShop\Storefront.ConfirmationWaiting "Waiting for the payment to be confirmed. This page updates by itself." %></span>
</div>
