<%-- Picking the order up (silvershop-suite/click-and-collect): whether it is ready, the chosen time and the shop.
     Scope: the page, with $Order and $SilverShopOrder. --%>
<% if not $SilverShopOrder.IsCancelled %><% with $SilverShopOrder %>
    <section class="silvershop-order-block silvershop-order-pickup" aria-labelledby="silvershop-order-pickup-title">
        <h2 class="silvershop-order-page__title" id="silvershop-order-pickup-title"><%t SilverShop\Storefront.OrderPickupTitle "Picking up" %></h2>
        <% if $Order.IsCollected %>
            <p><%t SilverShop\Storefront.OrderPickedUp "Picked up on {date}." date=$Order.Collected.Nice %></p>
        <% else_if $Order.IsReadyForPickup %>
            <p><%t SilverShop\Storefront.ConfirmationStepReady "Your order is ready to be picked up." %></p>
        <% else %>
            <p><%t SilverShop\Storefront.ConfirmationStepPickup "We send an email when it is ready to be picked up." %></p>
        <% end_if %>
        <% if $Moment %><p><%t SilverShop\Storefront.OrderPickupMoment "Chosen time: {moment}" moment=$Moment %></p><% end_if %>
        <% if $PickupStore %><p class="silvershop-order-pickup__store">$PickupStore</p><% end_if %>
    </section>
<% end_with %><% end_if %>
