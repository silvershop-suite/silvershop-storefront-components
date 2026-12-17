<%-- Title and tools: only what differs, copy a link, start again, and to the next products when they don't fit. Scope: the
     compare page. --%>
<header class="silvershop-compare__head" data-silvershop-compare-head>
    <div>
        <h1 class="silvershop-compare__title" tabindex="-1" data-silvershop-compare-heading><%t SilverShop\Storefront.Compare "Compare" %> <span class="silvershop-compare__count">$SilverShopCompare.Count</span></h1>
        <% if $Content %><div class="silvershop-compare__intro">$Content</div><% else_if $SilverShopCompare.Max %><p class="silvershop-compare__intro"><%t SilverShop\Storefront.CompareSub "Up to {max} at a time. Add another from any product card or product page." max=$SilverShopCompare.Max %></p><% end_if %>
    </div>
    <div class="silvershop-compare__tools">
        <% if $SilverShopCompare.DifferencesLabel %>
            <label class="silvershop-compare__switch"><input class="silvershop-compare__switch-input" type="checkbox" data-silvershop-compare-key="differences"> <%t SilverShop\Storefront.ShowDifferencesOnly "Show differences only" %></label>
            <span class="silvershop-compare__differences">$SilverShopCompare.DifferencesLabel</span>
        <% end_if %>
        <button class="silvershop-ui-button silvershop-compare__tool" type="button" data-silvershop-compare-share="$SilverShopCompare.ShareLink" hidden><% include SilverShop/Storefront/Icon Name='link' %> <span data-silvershop-compare-share-text><%t SilverShop\Storefront.CopyLink "Copy link" %></span></button>
        <a class="silvershop-ui-button silvershop-compare__tool" href="$SilverShopCompare.ClearLink" rel="nofollow" data-silvershop-compare-change><% include SilverShop/Storefront/Icon Name='x-circle' %> <%t SilverShop\Storefront.ClearAll "Clear all" %></a>
        <div class="silvershop-compare__steps" role="group" aria-label="<%t SilverShop\Storefront.ScrollProducts "Scroll products" %>">
            <button class="silvershop-compare__step" type="button" data-silvershop-compare-step="-1" aria-label="<%t SilverShop\Storefront.PreviousProducts "Previous products" %>"><% include SilverShop/Storefront/Icon Name='chevron-left' %></button>
            <button class="silvershop-compare__step" type="button" data-silvershop-compare-step="1" aria-label="<%t SilverShop\Storefront.NextProducts "Next products" %>"><% include SilverShop/Storefront/Icon Name='chevron-right' %></button>
        </div>
    </div>
</header>
