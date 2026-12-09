<%-- The steps of a stepped checkout; finished steps link back. Nothing on a one-page checkout. Scope: the checkout page. --%>
<% if $SilverShopCheckoutProgress %>
    <nav class="silvershop-checkout-progress" aria-label="<%t SilverShop\Storefront.CheckoutStepsLabel "Checkout steps" %>">
        <ol class="silvershop-checkout-progress__list" role="list">
            <% loop $SilverShopCheckoutProgress %>
                <li class="silvershop-checkout-progress__item silvershop-checkout-progress__item--$State"<% if $State == 'current' %> aria-current="step"<% end_if %>>
                    <% if $Link %><a class="silvershop-checkout-progress__link" href="$Link">$Title<span class="silvershop-ui-hidden-text"> (<%t SilverShop\Storefront.CheckoutStepDone "done" %>)</span></a>
                    <% else %><span class="silvershop-checkout-progress__link">$Title</span><% end_if %>
                </li>
            <% end_loop %>
        </ol>
    </nav>
<% end_if %>
