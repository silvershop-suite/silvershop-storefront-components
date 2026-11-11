<%-- silvershop/storefront — "what happens next" (overrides the module default). Included within
     CheckoutPage_complete, so $IsPending / $IsSuccess are in scope. Only timeframes the shop can stand behind. --%>
<section class="panel whats-next whats-next--row">
    <h2 class="panel__title"><%t SilverShop\OrderConfirmation.WhatsNextHeading 'What happens next' %></h2>
    <ol class="whats-next__list">
        <% if $IsPending %>
            <li class="whats-next__step whats-next__step--pending">
                <span class="whats-next__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-clock"/></svg></span>
                <div class="whats-next__body">
                    <span class="whats-next__title"><%t SilverShop\OrderConfirmation.StepConfirmTitle 'Confirming payment' %></span>
                    <p class="whats-next__text"><%t SilverShop\OrderConfirmation.StepConfirmPayment 'We confirm your payment — usually within a few minutes.' %></p>
                </div>
            </li>
            <li class="whats-next__step whats-next__step--future">
                <span class="whats-next__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-mail"/></svg></span>
                <div class="whats-next__body">
                    <span class="whats-next__title"><%t SilverShop\OrderConfirmation.StepEmailTitle 'Confirmation e-mail' %></span>
                    <p class="whats-next__text"><%t SilverShop\OrderConfirmation.StepEmailPending 'We e-mail your confirmation the moment the payment clears.' %></p>
                </div>
            </li>
            <li class="whats-next__step whats-next__step--future">
                <span class="whats-next__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-truck"/></svg></span>
                <div class="whats-next__body">
                    <span class="whats-next__title"><%t SilverShop\OrderConfirmation.StepShippedTitle 'On its way' %></span>
                    <p class="whats-next__text"><%t SilverShop\OrderConfirmation.StepShipped 'Your order is on its way, or ready for pick-up.' %></p>
                </div>
            </li>
        <% else %>
            <li class="whats-next__step whats-next__step--done">
                <span class="whats-next__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-mail"/></svg></span>
                <div class="whats-next__body">
                    <span class="whats-next__title"><%t SilverShop\OrderConfirmation.StepEmailTitle 'Confirmation e-mail' %></span>
                    <p class="whats-next__text"><%t SilverShop\OrderConfirmation.StepEmail 'We e-mail your order confirmation.' %></p>
                </div>
            </li>
            <li class="whats-next__step whats-next__step--current">
                <span class="whats-next__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-box"/></svg></span>
                <div class="whats-next__body">
                    <span class="whats-next__title"><%t SilverShop\OrderConfirmation.StepPackedTitle 'Made &amp; packed' %></span>
                    <p class="whats-next__text"><%t SilverShop\OrderConfirmation.StepPacked 'We prepare and pack your order (1 to 2 working days).' %></p>
                </div>
            </li>
            <li class="whats-next__step whats-next__step--future">
                <span class="whats-next__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-truck"/></svg></span>
                <div class="whats-next__body">
                    <span class="whats-next__title"><%t SilverShop\OrderConfirmation.StepShippedTitle 'On its way' %></span>
                    <p class="whats-next__text"><%t SilverShop\OrderConfirmation.StepShipped 'Your order is on its way, or ready for pick-up.' %></p>
                </div>
            </li>
        <% end_if %>
        <%-- Per-line made-to-order lead time (silvershop/product-status), from the immutable order-line snapshot. --%>
        <% loop $Order.Items %>
            <% if $HasProductStatus %>
            <li class="whats-next__step whats-next__step--leadtime">
                <span class="whats-next__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-clock"/></svg></span>
                <div class="whats-next__body">
                    <span class="whats-next__title">$TableTitle.XML</span>
                    <p class="whats-next__text"><strong>$StatusLabel.XML</strong><% if $LeadTimeText %> &mdash; $LeadTimeText.XML<% end_if %></p>
                </div>
            </li>
            <% end_if %>
        <% end_loop %>
    </ol>
</section>
