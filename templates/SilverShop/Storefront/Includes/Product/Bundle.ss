<%-- PDP bundle contents (soft-dep: silvershop/product-bundles). The module ships a
     self-guarding BundleContents include (renders nothing for non-bundle products);
     we host it in the page gutter. Scope: a product. --%>
<% if $ModuleExists('silvershop-suite/product-bundles') && $BundleItems %>
<section class="block" aria-label="<%t SilverShop\Storefront.BundleContents "What's in this bundle" %>">
    <div class="container container--narrow">
        <% include SilverShop\ProductBundles\BundleContents %>
    </div>
</section>
<% end_if %>
