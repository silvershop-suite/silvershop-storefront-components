<%-- Heading of the current step (stepped) or of the page (one page). Scope: the checkout page. --%>
<div class="silvershop-checkout__head">
    <% if $SilverShopCheckoutStep %><% with $SilverShopCheckoutStep %>
        <p class="silvershop-checkout__step"><%t SilverShop\Storefront.CheckoutStepOf "Step {number} of {count}" number=$Number count=$Count %></p>
        <h1 class="silvershop-checkout__title" tabindex="-1">$Title</h1>
        <% if $Intro %><p class="silvershop-checkout__intro">$Intro</p><% end_if %>
    <% end_with %><% else %>
        <h1 class="silvershop-checkout__title" tabindex="-1">$Title</h1>
    <% end_if %>
</div>
