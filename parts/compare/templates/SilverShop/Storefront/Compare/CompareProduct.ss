<%-- The head of a column: photo, brand and name. Without a brand an empty line. Scope: a product. --%>
<div class="silvershop-compare-product">
    <a class="silvershop-compare-product__remove" href="$SilverShopCompareLink" rel="nofollow" data-silvershop-compare-change aria-label="<%t SilverShop\Storefront.RemoveFromCompare "Remove {title} from the comparison" title=$Title %>"><% include SilverShop/Storefront/Icon Name='close' %></a>
    <% include SilverShop/Storefront/Compare/CompareImage Width=300 %>
    <% if $SilverShopCardBrand %><p class="silvershop-compare-product__brand">$SilverShopCardBrand</p><% else %><p class="silvershop-compare-product__brand"></p><% end_if %>
    <h2 class="silvershop-compare-product__title"><a class="silvershop-compare-product__link" href="$Link">$Title</a></h2>
</div>
