<%-- silvershop/storefront — Order confirmation / receipt.

     Overrides silvershop/core's SilverShop/Page/Layout/CheckoutPage_order.ss, shown
     after an order is placed (/checkout/order/{ID}) and when viewing a past order.
     The order body is core's own <% include SilverShop\Model\Order %> (addresses +
     line items + payments + notes) so every total and modifier is authoritative; the
     theme supplies the "thank you" framing and restyles core's .silvershop-receipt
     tables into clean grid rows (see _components.scss /* checkout */). --%>
<div class="silvershop-account silvershop-account--checkout-order container">
    <div class="silvershop-account__content order-detail">

        <% if $Order %>
            <% with $Order %>
                <header class="order-detail__head">
                    <% if $Up.Message %>
                        <p class="order-confirm__hero">
                            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg>
                            <span>$Up.Message</span>
                        </p>
                    <% end_if %>
                    <h1 class="silvershop-account__order-headline">
                        <%t SilverShop\Model\Order.OrderHeadline "Order #{OrderNo} {OrderDate}" OrderNo=$Reference OrderDate=$Created.Nice %>
                        <span class="badge badge--status badge--status-$Status">$Status</span>
                    </h1>
                    <p class="order-detail__meta">
                        <span><%t SilverShop\Storefront.OrderPlaced 'Placed' %> <strong>$Created.Nice</strong></span>
                        <% if $LatestEmail %><span><%t SilverShop\Storefront.OrderEmail 'Confirmation sent to' %> <strong>$LatestEmail</strong></span><% end_if %>
                    </p>
                </header>
            <% end_with %>
        <% else_if $Message %>
            <p class="order-confirm__hero"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-info"/></svg> <span>$Message</span></p>
        <% end_if %>

        <% if $Order %>
            <div class="order-detail__body silvershop-typography">
                <% with $Order %>
                    <% include SilverShop\Model\Order %>
                <% end_with %>
                <% if $Form %>
                    <div class="order-detail__actions">$Form</div>
                <% end_if %>
            </div>
        <% end_if %>
    </div>
</div>
