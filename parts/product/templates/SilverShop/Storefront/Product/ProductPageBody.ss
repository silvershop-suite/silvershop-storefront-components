<%-- Everything inside the product page. Also for a site that shows the product in a template of its own: that has the element
     around it from Layout/Product.ss and this one include. Scope: the product page. --%>
<div class="silvershop-product-page__layout">
    <div class="silvershop-product-page__head">
        <% include SilverShop/Storefront/Product/ProductPlace Place='above-title' %>
        <% include SilverShop/Storefront/Product/ProductHead %>
        <% include SilverShop/Storefront/Product/ProductPlace Place='below-title' %>
    </div>
    <div class="silvershop-product-page__images">
        <% include SilverShop/Storefront/Product/ProductImages %>
    </div>
    <div class="silvershop-product-page__buy">
        <div class="silvershop-product-page__price">
            <% include SilverShop/Storefront/Product/ProductPrice %>
            <% include SilverShop/Storefront/Product/ProductPlace Place='below-price' %>
        </div>
        <% if $SilverShopProduct.State == 'for-sale' %>$Form.SilverShopProductForm<% else %><% include SilverShop/Storefront/Product/ProductAvailability %><% end_if %>
        <% include SilverShop/Storefront/Product/ProductPlace Place='below-button' %>
        <% include SilverShop/Storefront/Product/ProductExtra %>
        <% include SilverShop/Storefront/Product/ProductCode %>
    </div>
</div>
<% include SilverShop/Storefront/Product/ProductPlace Place='sections' %>
<% include SilverShop/Storefront/Product/ProductData %>
