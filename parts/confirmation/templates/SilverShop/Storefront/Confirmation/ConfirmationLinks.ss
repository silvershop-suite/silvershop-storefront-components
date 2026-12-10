<%-- Where to go from here: the confirmation (already paid), the invoice (silvershop-suite/invoicing), withdrawing from the
     purchase (silvershop-suite/withdrawal), the customer's orders and the shop. Scope: $SilverShopConfirmation. --%>
<p class="silvershop-confirmation-links">
    <% if $IsAlreadyPaid %><a class="silvershop-ui-button silvershop-ui-button--primary" href="$Order.ConfirmationLink"><%t SilverShop\Storefront.ConfirmationView "View the order" %></a><% end_if %>
    <a class="silvershop-ui-button" href="$ContinueLink"><%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue Shopping" %></a>
    <% if $IsSuccess %>
        <% if $Order.hasMethod('CustomerInvoices') %><% loop $Order.CustomerInvoices %><a class="silvershop-ui-link" href="$DocumentURL/pdf"><%t SilverShop\OrderConfirmation.DownloadInvoice "Download invoice (PDF)" %></a><% end_loop %><% end_if %>
        <% if $OrdersLink %><a class="silvershop-ui-link" href="$OrdersLink"><%t SilverShop\Storefront.BackToOrders "All orders" %></a><% end_if %>
        <% if $Order.hasMethod('CanWithdraw') && $Order.CanWithdraw && not $Order.HasConfirmedWithdrawal %><a class="silvershop-ui-link" href="$Order.WithdrawalLink"><%t SilverShop\Withdrawal\Includes\WithdrawalButton.Label "Withdraw from this purchase" %></a><% end_if %>
    <% end_if %>
</p>
