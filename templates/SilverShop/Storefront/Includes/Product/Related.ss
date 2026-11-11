<%-- PDP related-products strip (soft-dep: silvershop/related-products). Reuses the
     ProductCard atom. Renders nothing without the module or related items.
     Scope: a product. --%>
<% if $ModuleExists('silvershop-suite/related-products') && $RelatedItems.exists %>
<section class="shop-related" aria-labelledby="pdp-related-title">
    <div class="container">
        <div class="block__head">
            <div>
                <span class="eyebrow"><%t SilverShop\Storefront.YouMayAlsoLike "You may also like" %></span>
                <h2 id="pdp-related-title"><%t SilverShop\Storefront.RelatedProducts "Related products" %></h2>
            </div>
        </div>
        <ul class="product-grid">
            <% loop $RelatedItems %>
                <% include SilverShop/Storefront/Includes/ProductCard %>
            <% end_loop %>
        </ul>
    </div>
</section>
<% end_if %>
