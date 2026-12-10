<%-- Core's form for a placed order (OrderActionsForm): the payment methods as cards and the button to pay; cancelling the
     order is a plain link under it. Scope: the form. --%>
<form $AttributesHTML>
    <% if $Message %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$Message</p><% end_if %>
    <div class="silvershop-ui-fields silvershop-checkout-form__fields">
        <% loop $Fields %><% if $Name == 'PaymentMethod' %><div class="silvershop-payment-method">$FieldHolder</div><% else %>$FieldHolder<% end_if %><% end_loop %>
    </div>
    <div class="silvershop-confirmation-retry__actions">
        <% loop $Actions %>
            <button class="<% if $Name == 'action_docancel' %>silvershop-ui-link<% else %>silvershop-ui-button silvershop-ui-button--primary<% end_if %>" type="submit" name="$Name" id="$ID" value="1" data-silvershop-checkout-submit<% if $Name == 'action_docancel' %> formnovalidate<% end_if %>>$Title</button>
        <% end_loop %>
    </div>
</form>
