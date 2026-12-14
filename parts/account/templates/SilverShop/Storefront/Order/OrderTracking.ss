<%-- Following the parcel (silvershop-suite/shipping-labels): a link to the carrier's page, or else the code as text.
     Scope: the page, with $Order and $SilverShopOrder. --%>
<% if not $SilverShopOrder.IsCancelled %><% with $Order %>
    <section class="silvershop-order-block silvershop-order-tracking" aria-labelledby="silvershop-order-tracking-title">
        <h2 class="silvershop-order-page__title" id="silvershop-order-tracking-title"><%t SilverShop\Storefront.OrderTrackingTitle "Follow the parcel" %></h2>
        <p class="silvershop-order-tracking__code"><%t SilverShop\Storefront.OrderTrackingCode "Track and trace code: {code}" code=$TrackingNumber %></p>
        <% if $TrackingUrl %><p><a class="silvershop-ui-button silvershop-ui-button--primary" href="$TrackingUrl" rel="noopener noreferrer"><%t SilverShop\Storefront.OrderTrackingTitle "Follow the parcel" %></a></p><% end_if %>
    </section>
<% end_with %><% end_if %>
