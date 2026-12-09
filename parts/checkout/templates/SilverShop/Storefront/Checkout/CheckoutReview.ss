<%-- "Check your order" before paying, each row with a link to change it. Scope: the checkout page. --%>
<section class="silvershop-checkout-review" aria-labelledby="silvershop-checkout-review-title">
    <h2 class="silvershop-checkout-review__title" id="silvershop-checkout-review-title"><%t SilverShop\Storefront.CheckoutReviewTitle "Check your order" %></h2>
    <dl class="silvershop-checkout-review__list">
        <% loop $SilverShopCheckoutReview %>
            <div class="silvershop-checkout-review__row">
                <dt>$Label</dt>
                <dd>$Value</dd>
                <% if $Link %><dd class="silvershop-checkout-review__change"><a class="silvershop-ui-link" href="$Link"><%t SilverShop\Storefront.CheckoutChange "Change" %><span class="silvershop-ui-hidden-text"> $Label</span></a></dd><% end_if %>
            </div>
        <% end_loop %>
    </dl>
</section>
