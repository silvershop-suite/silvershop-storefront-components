<%-- Core's payment page (checkout/payment): the card form after the last step, for a gateway that takes the card on
     the shop's own page. Same frame as the checkout page. --%>
<div class="silvershop-ui silvershop-checkout silvershop-checkout--payment $SilverShopContainerClass" data-silvershop-checkout>
    <% if $Cart %>
        <% include SilverShop/Storefront/Checkout/CheckoutProgress %>
        <div class="silvershop-checkout__layout">
            <div class="silvershop-checkout__main">
                <div class="silvershop-checkout__head">
                    <h1 class="silvershop-checkout__title" tabindex="-1">$Title</h1>
                    <p class="silvershop-checkout__intro"><%t SilverShop\Storefront.CheckoutPaymentIntro "Fill in your card details. Your order is placed as soon as the payment has gone through." %></p>
                </div>
                <% if $SilverShopCheckoutPaymentNotice %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$SilverShopCheckoutPaymentNotice</p><% end_if %>
                <% if $OrderForm %>$OrderForm.SilverShopCheckoutForm<% end_if %>
            </div>
            <aside class="silvershop-checkout__aside" aria-labelledby="silvershop-checkout-summary-title">
                <% include SilverShop/Storefront/Checkout/CheckoutSummary %>
            </aside>
        </div>
    <% else %>
        <% include SilverShop/Storefront/Checkout/CheckoutEmpty %>
    <% end_if %>
</div>
