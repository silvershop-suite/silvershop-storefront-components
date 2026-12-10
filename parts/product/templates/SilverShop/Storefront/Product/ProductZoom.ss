<%-- The enlarged photos and videos: the script fills the strip when it opens, with the template at the end for a video. A site
     with silvershop-suite/cookieconsent asks before it plays, until the visitor allows it. Scope: the product page. --%>
<dialog class="silvershop-product-zoom" aria-label="<%t SilverShop\Storefront.ProductImages "Product images" %>" data-silvershop-product-zoom>
    <ul class="silvershop-product-zoom__strip" role="list" data-silvershop-product-zoom-strip></ul>
    <button class="silvershop-ui-button silvershop-ui-button--icon silvershop-product-zoom__button silvershop-product-zoom__button--close" type="button" aria-label="<%t SilverShop\Storefront.Close "Close" %>" data-silvershop-product-zoom-close><% include SilverShop/Storefront/Icon Name='close' %></button>
    <% if $SilverShopProduct.Images.Count > 1 %>
        <button class="silvershop-ui-button silvershop-ui-button--icon silvershop-product-zoom__button silvershop-product-zoom__button--previous" type="button" aria-label="<%t SilverShop\Storefront.Previous "Previous" %>" data-silvershop-product-zoom-step="-1"><% include SilverShop/Storefront/Icon Name='chevron-left' %></button>
        <button class="silvershop-ui-button silvershop-ui-button--icon silvershop-product-zoom__button silvershop-product-zoom__button--next" type="button" aria-label="<%t SilverShop\Storefront.Next "Next" %>" data-silvershop-product-zoom-step="1"><% include SilverShop/Storefront/Icon Name='chevron-right' %></button>
    <% end_if %>
    <template data-silvershop-product-video-panel>
        <div class="silvershop-product-video">
            <div class="silvershop-product-video__panel">
                <button class="silvershop-ui-button silvershop-ui-button--primary" type="button" data-silvershop-product-video-play><% include SilverShop/Storefront/Icon Name='play' %><%t SilverShop\Storefront.ProductVideoPlay "Play video" %></button>
                <p class="silvershop-product-video__note"><%t SilverShop\Storefront.ProductVideoNote "The video comes from YouTube or Vimeo, which can place cookies." %></p>
                <button class="silvershop-ui-link" type="button" data-silvershop-product-video-always hidden><%t SilverShop\Storefront.ProductVideoAlways "Always allow videos" %></button>
            </div>
        </div>
    </template>
</dialog>
