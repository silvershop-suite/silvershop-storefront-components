<%-- The enlarged photos: the script fills the strip when it opens. Scope: the product page. --%>
<dialog class="silvershop-product-zoom" aria-label="<%t SilverShop\Storefront.ProductImages "Product images" %>" data-silvershop-product-zoom>
    <ul class="silvershop-product-zoom__strip" role="list" data-silvershop-product-zoom-strip></ul>
    <button class="silvershop-ui-button silvershop-ui-button--icon silvershop-product-zoom__button silvershop-product-zoom__button--close" type="button" aria-label="<%t SilverShop\Storefront.Close "Close" %>" data-silvershop-product-zoom-close><% include SilverShop/Storefront/Icon Name='close' %></button>
    <% if $SilverShopProduct.Images.Count > 1 %>
        <button class="silvershop-ui-button silvershop-ui-button--icon silvershop-product-zoom__button silvershop-product-zoom__button--previous" type="button" aria-label="<%t SilverShop\Storefront.Previous "Previous" %>" data-silvershop-product-zoom-step="-1"><% include SilverShop/Storefront/Icon Name='chevron-left' %></button>
        <button class="silvershop-ui-button silvershop-ui-button--icon silvershop-product-zoom__button silvershop-product-zoom__button--next" type="button" aria-label="<%t SilverShop\Storefront.Next "Next" %>" data-silvershop-product-zoom-step="1"><% include SilverShop/Storefront/Icon Name='chevron-right' %></button>
    <% end_if %>
</dialog>
