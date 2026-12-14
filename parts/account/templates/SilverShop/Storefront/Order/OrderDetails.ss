<%-- Delivery, addresses, payment, contact, gift and notes, as in the checkout's review. Scope: $SilverShopOrder. --%>
<section class="silvershop-checkout-review silvershop-order-details" aria-labelledby="silvershop-order-details-title">
    <h2 class="silvershop-checkout-review__title" id="silvershop-order-details-title"><%t SilverShop\Storefront.ConfirmationDetails "Details" %></h2>
    <dl class="silvershop-checkout-review__list">
        <% loop $Rows %><div class="silvershop-checkout-review__row"><dt>$Label</dt><dd>$Value</dd></div><% end_loop %>
    </dl>
</section>
