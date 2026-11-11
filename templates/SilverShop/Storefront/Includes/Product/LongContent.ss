<%-- PDP long description (full-width band under the gallery/buy row). Renders the
     product's CMS content as prose; nothing when empty. Scope: a product. --%>
<% if $Content %>
<section class="block" aria-label="<%t SilverShop\Storefront.ProductDetails "Product details" %>">
    <div class="container container--narrow">
        <div class="prose">
            $Content
        </div>
    </div>
</section>
<% end_if %>
