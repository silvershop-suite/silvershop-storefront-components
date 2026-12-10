<%-- Delivery, payment, contact, billing address, gift and notes, as in the checkout's review.
     Scope: $SilverShopConfirmation. --%>
<section class="silvershop-checkout-review silvershop-confirmation-details" aria-labelledby="silvershop-confirmation-details-title">
    <h2 class="silvershop-checkout-review__title" id="silvershop-confirmation-details-title"><%t SilverShop\Storefront.ConfirmationDetails "Details" %></h2>
    <dl class="silvershop-checkout-review__list">
        <% loop $Rows %><div class="silvershop-checkout-review__row"><dt>$Label</dt><dd>$Value</dd></div><% end_loop %>
    </dl>
</section>
