<%-- Nothing to compare yet. Scope: the compare page. --%>
<div class="silvershop-compare-empty">
    <span class="silvershop-compare-empty__icon"><% include SilverShop/Storefront/Icon Name='compare' %></span>
    <h1 class="silvershop-compare-empty__title" tabindex="-1" data-silvershop-compare-heading><%t SilverShop\Storefront.CompareEmptyHeading "Nothing to compare yet" %></h1>
    <p class="silvershop-compare-empty__text"><%t SilverShop\Storefront.CompareEmptyHint "Choose two or more products with the compare button on a product card or product page. They line up here, side by side." %></p>
    <a class="silvershop-ui-button silvershop-ui-button--primary" href="$SilverShopCompare.ShopLink"><%t SilverShop\Storefront.BrowseProducts "Browse products" %></a>
</div>
