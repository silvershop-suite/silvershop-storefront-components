<%-- A checkout form (every step, or the whole one-page form): its message, the errors with a link to each field, the
     fields, then back and continue. Scope: the form. --%>
<form $AttributesHTML>
    <% if $Message %>
        <% if $MessageType == 'good' %><p class="silvershop-ui-message silvershop-ui-message--good" role="status">$Message</p>
        <% else %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$Message</p><% end_if %>
    <% end_if %>
    <% if $SilverShopCheckoutErrors %>
        <div class="silvershop-ui-message silvershop-ui-message--bad silvershop-checkout-form__errors" role="alert" tabindex="-1" data-silvershop-checkout-errors>
            <p class="silvershop-checkout-form__errors-title"><%t SilverShop\Storefront.CheckoutErrorsTitle "Please check the following:" %></p>
            <ul class="silvershop-checkout-form__errors-list">
                <% loop $SilverShopCheckoutErrors %><li><a class="silvershop-ui-link" href="$Link" data-silvershop-checkout-error="$ID">$Message</a></li><% end_loop %>
            </ul>
        </div>
    <% end_if %>
    <div class="silvershop-ui-fields silvershop-checkout-form__fields">
        <% loop $Fields %>$FieldHolder<% end_loop %>
    </div>
    <p class="silvershop-checkout-form__required" aria-hidden="true"><%t SilverShop\Storefront.RequiredLegend "indicates a required field" %></p>
    <div class="silvershop-checkout-form__nav">
        <% if $Controller.SilverShopCheckoutBackLink %><a class="silvershop-ui-link" href="$Controller.SilverShopCheckoutBackLink"><% include SilverShop/Storefront/Icon Name='chevron-left' %> $Controller.SilverShopCheckoutBackLabel</a><% end_if %>
        <% loop $Actions %>
            <button class="silvershop-ui-button silvershop-ui-button--primary silvershop-checkout-form__submit" type="submit" name="$Name" id="$ID" data-silvershop-checkout-submit>$Title</button>
        <% end_loop %>
    </div>
</form>
