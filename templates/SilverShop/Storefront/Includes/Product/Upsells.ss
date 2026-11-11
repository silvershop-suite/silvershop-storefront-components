<%-- PDP up-sell strip (soft-dep: silvershop/related-products). Reuses the ProductCard
     atom in a horizontal scroll grid. Renders nothing without the module or upsells.
     Scope: a product. --%>
<% if $ModuleExists('silvershop-suite/related-products') && $UpSells.exists %>
<section class="shop-upsells" aria-labelledby="pdp-upsell-title">
    <div class="container">
        <div class="block__head">
            <div>
                <span class="eyebrow"><%t SilverShop\Storefront.GoesWellWith "Goes well with" %></span>
                <h2 id="pdp-upsell-title"><%t SilverShop\Storefront.YouMayAlsoLike "You may also like" %></h2>
            </div>
        </div>
        <ul class="product-grid product-grid--scroll">
            <% loop $UpSells %>
                <% include SilverShop/Storefront/Includes/ProductCard %>
            <% end_loop %>
        </ul>
    </div>
</section>
<% end_if %>
