<%-- Checkout page, stepped or one page (core's CheckoutPage.steps). The parts live in SilverShop/Storefront/Checkout;
     a site overrides the one it wants to change. --%>
<div class="silvershop-ui silvershop-checkout" data-silvershop-checkout>
    <% if $Cart %>
        <% include SilverShop/Storefront/Checkout/CheckoutProgress %>
        <div class="silvershop-checkout__layout">
            <div class="silvershop-checkout__main">
                <% include SilverShop/Storefront/Checkout/CheckoutHead %>
                <% if $SilverShopCheckoutChangedNotice %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$SilverShopCheckoutChangedNotice</p><% end_if %>
                <% if $SilverShopCheckoutPaymentNotice %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$SilverShopCheckoutPaymentNotice</p><% end_if %>
                <% if $SilverShopCheckoutReview %><% include SilverShop/Storefront/Checkout/CheckoutReview %><% end_if %>
                <% if $OrderForm %>$OrderForm.setTemplate('SilverShop/Storefront/Checkout/CheckoutForm')<% end_if %>
            </div>
            <aside class="silvershop-checkout__aside" aria-labelledby="silvershop-checkout-summary-title">
                <% include SilverShop/Storefront/Checkout/CheckoutSummary %>
            </aside>
        </div>
    <% else %>
        <% if $SilverShopCheckoutChangedNotice %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$SilverShopCheckoutChangedNotice</p><% end_if %>
        <% include SilverShop/Storefront/Checkout/CheckoutEmpty %>
    <% end_if %>
</div>
