<%-- The text of the product. Scope: the product page. --%>
<% if $Content %>
    <section class="silvershop-product-section" aria-labelledby="silvershop-product-description">
        <h2 class="silvershop-product-section__title" id="silvershop-product-description"><%t SilverShop\Storefront.ProductDetails "Product details" %></h2>
        <div class="silvershop-product-section__text">$Content</div>
    </section>
<% end_if %>
