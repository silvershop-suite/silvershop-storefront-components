<%-- Core's form for a placed order (OrderActionsForm), to cancel it: the customer confirms first, without script too.
     Scope: the form. --%>
<form $AttributesHTML>
    <% if $Message %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$Message</p><% end_if %>
    <% loop $Fields %>$FieldHolder<% end_loop %>
    <details class="silvershop-order-cancel__confirm">
        <summary class="silvershop-ui-link"><%t SilverShop\Storefront.OrderCancel "Cancel this order" %></summary>
        <p class="silvershop-order-cancel__question"><%t SilverShop\Storefront.OrderCancelQuestion "Cancel this order? This can't be undone." %></p>
        <% loop $Actions %><button class="silvershop-ui-button" type="submit" name="$Name" id="$ID" value="1" formnovalidate data-silvershop-checkout-submit>$Title</button><% end_loop %>
    </details>
</form>
