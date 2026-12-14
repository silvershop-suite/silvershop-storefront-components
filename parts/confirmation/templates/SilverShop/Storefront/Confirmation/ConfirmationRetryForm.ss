<%-- Core's form for a placed order (OrderActionsForm): the payment methods as cards, the card fields as on the checkout's
     payment page, and the button to pay; cancelling the order is a plain link under it. After a refused attempt the message
     or the list of errors gets the focus (with the checkout's script). Scope: the form. --%>
<form $AttributesHTML>
    <% if $SilverShopCheckoutErrors %>
        <div class="silvershop-ui-message silvershop-ui-message--bad silvershop-checkout-form__errors" role="alert" tabindex="-1" data-silvershop-checkout-errors>
            <p class="silvershop-checkout-form__errors-title"><%t SilverShop\Storefront.CheckoutErrorsTitle "Please check the following:" %></p>
            <ul class="silvershop-checkout-form__errors-list">
                <% loop $SilverShopCheckoutErrors %><li><a class="silvershop-ui-link" href="$Link" data-silvershop-checkout-error="$ID">$Message</a></li><% end_loop %>
            </ul>
        </div>
    <% else_if $Message %>
        <p class="silvershop-ui-message silvershop-ui-message--bad silvershop-checkout-form__errors" role="alert" tabindex="-1" data-silvershop-checkout-errors>$Message</p>
    <% end_if %>
    <div class="silvershop-ui-fields silvershop-checkout-form__fields">
        <% loop $Fields %><% if $Name == 'PaymentMethod' %><div class="silvershop-payment-method">$FieldHolder</div><% else %>$FieldHolder<% end_if %><% end_loop %>
    </div>
    <div class="silvershop-confirmation-retry__actions">
        <% loop $Actions %>
            <button class="<% if $Name == 'action_docancel' %>silvershop-ui-link<% else %>silvershop-ui-button silvershop-ui-button--primary<% end_if %>" type="submit" name="$Name" id="$ID" value="1" data-silvershop-checkout-submit<% if $Name == 'action_docancel' %> formnovalidate<% end_if %>>$Title</button>
        <% end_loop %>
    </div>
</form>
