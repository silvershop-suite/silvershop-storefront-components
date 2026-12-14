<%-- Where to go from here: the confirmation (already paid), the invoice (silvershop-suite/invoicing, with the guest's
     token where the module gives one), the customer's orders and the shop. Scope: $SilverShopConfirmation. --%>
<p class="silvershop-confirmation-links">
    <% if $IsAlreadyPaid %><a class="silvershop-ui-button silvershop-ui-button--primary" href="$Order.ConfirmationLink"><%t SilverShop\Storefront.ConfirmationView "View the order" %></a><% end_if %>
    <a class="silvershop-ui-button" href="$ContinueLink"><%t SilverShop\Cart\ShoppingCart.ContinueShopping "Continue Shopping" %></a>
    <% if $IsSuccess %>
        <% if $Order.hasMethod('CustomerInvoices') %><% loop $Order.CustomerInvoices %><a class="silvershop-ui-link" href="<% if $PdfLink %>$PdfLink<% else %>$DocumentURL/pdf<% end_if %>"><%t SilverShop\OrderConfirmation.DownloadInvoice "Download invoice (PDF)" %></a><% end_loop %><% end_if %>
        <% if $OrdersLink %><a class="silvershop-ui-link" href="$OrdersLink"><%t SilverShop\Storefront.BackToOrders "All orders" %></a><% end_if %>
    <% end_if %>
</p>
