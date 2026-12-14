<%-- A payment that didn't come through: the way to pay after all. With the checkout's script the form is sent once and the
     card fields follow the chosen method. Scope: $SilverShopConfirmation. --%>
<section class="silvershop-confirmation-retry" data-silvershop-checkout aria-labelledby="silvershop-confirmation-retry-title">
    <h2 class="silvershop-confirmation__title" id="silvershop-confirmation-retry-title"><% if $CanRetry %><%t SilverShop\Storefront.ConfirmationRetryTitle "Pay again" %><% else %><%t SilverShop\Storefront.ConfirmationContactTitle "Pay for your order" %><% end_if %></h2>
    <% if not $CanRetry %><p class="silvershop-confirmation-retry__text"><%t SilverShop\Storefront.ConfirmationContact "Contact us to pay for your order, and mention the order number." %></p><% end_if %>
    $RetryForm
    <% if $OtherWaysToPay %><p class="silvershop-confirmation-retry__text">$OtherWaysToPay</p><% end_if %>
</section>
