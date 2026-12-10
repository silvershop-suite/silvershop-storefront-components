<%-- Better or other versions, chosen by the shop (silvershop-suite/related-products), as product cards. Scope: the product
     page. --%>
<section class="silvershop-product-section" aria-labelledby="silvershop-product-up-sells">
    <h2 class="silvershop-product-section__title" id="silvershop-product-up-sells"><%t SilverShop\Storefront.YouMayAlsoLike "You may also like" %></h2>
    <% include SilverShop/Storefront/Card/ProductGrid Products=$UpSells %>
</section>
