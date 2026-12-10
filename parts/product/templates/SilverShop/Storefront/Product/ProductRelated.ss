<%-- Related products (silvershop-suite/related-products), as product cards. Scope: the product page. --%>
<section class="silvershop-product-section" aria-labelledby="silvershop-product-related">
    <h2 class="silvershop-product-section__title" id="silvershop-product-related"><%t SilverShop\Storefront.RelatedProducts "Related products" %></h2>
    <% include SilverShop/Storefront/Card/ProductGrid Products=$RelatedItems %>
</section>
