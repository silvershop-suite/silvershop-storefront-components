<%-- What happens next, only what is known for this order. Scope: $SilverShopConfirmation. --%>
<section class="silvershop-confirmation-steps" aria-labelledby="silvershop-confirmation-steps-title">
    <h2 class="silvershop-confirmation__title" id="silvershop-confirmation-steps-title"><%t SilverShop\OrderConfirmation.WhatsNextHeading "What happens next" %></h2>
    <ol class="silvershop-confirmation-steps__list" role="list">
        <% loop $Steps %><li class="silvershop-confirmation-steps__item"><span>$Text</span></li><% end_loop %>
    </ol>
</section>
