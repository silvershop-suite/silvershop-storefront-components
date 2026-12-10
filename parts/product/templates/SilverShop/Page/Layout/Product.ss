<%-- Product page. The parts live in SilverShop/Storefront/Product; a site overrides the one it wants to change. --%>
<div class="silvershop-ui silvershop-product-page $SilverShopContainerClass" data-silvershop-product>
    <div class="silvershop-product-page__layout">
        <div class="silvershop-product-page__head">
            <% include SilverShop/Storefront/Product/ProductHead %>
        </div>
        <div class="silvershop-product-page__images">
            <% include SilverShop/Storefront/Product/ProductImages %>
        </div>
        <div class="silvershop-product-page__buy">
            <% include SilverShop/Storefront/Product/ProductPrice %>
            <% if $SilverShopProduct.State == 'for-sale' %>$Form.SilverShopProductForm<% else %><% include SilverShop/Storefront/Product/ProductAvailability %><% end_if %>
            <% include SilverShop/Storefront/Product/ProductExtra %>
            <% include SilverShop/Storefront/Product/ProductCode %>
        </div>
    </div>
    <% include SilverShop/Storefront/Product/ProductDescription %>
    <% include SilverShop/Storefront/Product/ProductData %>
</div>
$ElementalArea
