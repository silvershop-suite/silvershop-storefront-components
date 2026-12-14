<%-- Core's form for a placed order (OrderActionsForm), to pay: the payment methods as cards and the button with the
     amount. Scope: the form. --%>
<form $AttributesHTML>
    <% if $Message %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$Message</p><% end_if %>
    <div class="silvershop-ui-fields silvershop-checkout-form__fields">
        <% loop $Fields %><% if $Name == 'PaymentMethod' %><div class="silvershop-payment-method">$FieldHolder</div><% else %>$FieldHolder<% end_if %><% end_loop %>
    </div>
    <div class="silvershop-order-pay__actions">
        <% loop $Actions %><button class="silvershop-ui-button silvershop-ui-button--primary" type="submit" name="$Name" id="$ID" value="1" data-silvershop-checkout-submit>$Title</button><% end_loop %>
    </div>
</form>
