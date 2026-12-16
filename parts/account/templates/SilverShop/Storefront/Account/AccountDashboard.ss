<%-- The top of the account's first page: the greeting and the newest order with its progress. Scope: $SilverShopAccount. --%>
<section class="silvershop-account-section silvershop-account-dashboard" aria-labelledby="silvershop-account-title">
    <div class="silvershop-account-dashboard__greeting">
        <h1 class="silvershop-account-dashboard__title" id="silvershop-account-title">$Greeting</h1>
        <% if $PageContent %>
            <div class="silvershop-account__content">$PageContent</div>
        <% else %>
            <p><%t SilverShop\Storefront.DashboardIntro "Your orders, addresses and settings, all in one place." %></p>
        <% end_if %>
    </div>
    <% if $LatestOrder %><% with $LatestOrder %>
        <article class="silvershop-account-panel silvershop-account-order-card" aria-labelledby="silvershop-account-latest-title">
            <div class="silvershop-account-order-card__head">
                <h2 class="silvershop-account-order-card__ref" id="silvershop-account-latest-title"><%t SilverShop\Model\Order.db_Reference "Reference" %> $Reference <span>· <time datetime="$PlacedISO">$Placed</time></span></h2>
                <span class="silvershop-account-status silvershop-account-status--$Tone">$StateText</span>
            </div>
            <% include SilverShop/Storefront/Account/AccountTimeline %>
            <ul class="silvershop-account-order-card__lines" role="list">
                <% loop $Lines %><li class="silvershop-checkout-line"><% include SilverShop/Storefront/Checkout/CheckoutLine ShowUnitPrice=true %></li><% end_loop %>
            </ul>
            <% if $MoreLines %><p class="silvershop-account-order-card__more"><%t SilverShop\Storefront.AccountMoreLines "and {count} more" count=$MoreLines %></p><% end_if %>
            <p class="silvershop-account-order-card__total"><% include SilverShop/Storefront/Icon Name='box' %><span><%t SilverShop\Storefront.AccountItems "{count} items" count=$ItemCount %> · <%t SilverShop\Model\Order.Total "Total" %> <strong>$Total</strong></span></p>
            <p class="silvershop-account-order-card__actions"><a class="silvershop-ui-button silvershop-ui-button--primary silvershop-account-order-card__view" href="$Link"><%t SilverShop\Generic.View "View" %><span class="silvershop-ui-hidden-text">: $Reference</span></a></p>
        </article>
    <% end_with %><% else %>
        <article class="silvershop-account-panel silvershop-account-order-card">
            <p class="silvershop-account-order-card__total"><% include SilverShop/Storefront/Icon Name='box' %><span><%t SilverShop\Storefront.AccountNoOrders "No orders yet." %></span></p>
            <p class="silvershop-account-order-card__actions"><a class="silvershop-ui-button silvershop-ui-button--primary" href="$ShopLink"><%t SilverShop\Storefront.AccountToShop "To the shop" %></a></p>
        </article>
    <% end_if %>
</section>
