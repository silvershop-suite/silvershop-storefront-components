<%-- The photos and videos: a strip to swipe or scroll with small ones below, or a tile of the same size without any. The script
     brings the strip to a small photo or to the chosen variation, and enlarges a photo. Without it, each photo is a link to
     the large one and each video to its own page. Nothing comes from YouTube or Vimeo before a click on the video. The frame
     has the photo shape of the product (PhotoShape: a class, none for the stylesheet's square); the small ones stay square.
     Scope: the product page. --%>
<div class="silvershop-product-images<% if $SilverShopPhotoShape %> silvershop-product-images--$SilverShopPhotoShape<% end_if %>">
    <div class="silvershop-product-images__main">
        <% if $SilverShopProduct.Images %>
            <ul class="silvershop-product-images__strip" role="list" aria-label="<%t SilverShop\Storefront.ProductImages "Product images" %>" data-silvershop-product-strip>
                <% loop $SilverShopProduct.Images %>
                    <li class="silvershop-product-images__item"><a class="silvershop-product-images__link<% if $Video %> silvershop-product-images__link--video<% end_if %>" href="<% if $Video %>$Video.Link.ATT" target="_blank" rel="noopener" data-silvershop-product-video="$Video.Source.ATT<% else %>$Image.FitMax(2000,2000).URL<% end_if %>" data-silvershop-product-enlarge>
                        <% if $Image %><img class="silvershop-product-images__image" src="$Image.FitMax(1200,1200).URL" srcset="$Image.FitMax(600,600).URL {$Image.FitMax(600,600).Width}w, $Image.FitMax(1200,1200).URL {$Image.FitMax(1200,1200).Width}w" sizes="(min-width: 768px) 50vw, 100vw" alt="$Alt.ATT" width="$Image.FitMax(1200,1200).Width" height="$Image.FitMax(1200,1200).Height"<% if $IsFirst %> fetchpriority="high"<% else %> loading="lazy"<% end_if %>><% else %><span class="silvershop-product-images__image"></span><% end_if %>
                        <% if $Video %><span class="silvershop-product-images__play"><% include SilverShop/Storefront/Icon Name='play' %></span><span class="silvershop-ui-badge silvershop-product-images__source"><%t SilverShop\Storefront.ProductVideoFrom "Video from {name}" name=$Video.Provider %></span>
                        <% else %><span class="silvershop-ui-hidden-text"> (<%t SilverShop\Storefront.ProductEnlarge "Enlarge image" %>)</span><% end_if %>
                    </a></li>
                <% end_loop %>
            </ul>
            <% if $SilverShopProductPart.JS %><span class="silvershop-product-images__hint"><% include SilverShop/Storefront/Icon Name='expand' %></span><% end_if %>
        <% else %>
            <span class="silvershop-product-images__placeholder"><% include SilverShop/Storefront/Icon Name='box' %></span>
        <% end_if %>
        <% if $SilverShopProduct.State == 'sold-out' %><p class="silvershop-ui-badge silvershop-ui-badge--sold-out silvershop-product-images__badge"><%t SilverShop\Storefront.SoldOut "Sold out" %></p><% end_if %>
    </div>
    <% if $SilverShopProduct.Images.Count > 1 %>
        <ul class="silvershop-product-images__thumbs" role="list">
            <% loop $SilverShopProduct.Images %>
                <li class="silvershop-product-images__thumb"><a class="silvershop-product-images__thumb-link" href="<% if $Video %>$Video.Link.ATT" target="_blank" rel="noopener<% else %>$Image.FitMax(2000,2000).URL<% end_if %>" aria-label="<% if $Video %><%t SilverShop\Storefront.ProductVideoNumber "Video {number}" number=$Number %><% else %><%t SilverShop\Storefront.ProductImageNumber "Image {number}" number=$Number %><% end_if %>"<% if $IsFirst %> aria-current="true"<% end_if %> data-silvershop-product-thumb><% if $Image %><img class="silvershop-product-images__thumb-image" src="$Image.FillMax(160,160).URL" alt="" width="160" height="160"><% else %><span class="silvershop-product-images__thumb-image"></span><% end_if %><% if $Video %><span class="silvershop-product-images__thumb-play"><% include SilverShop/Storefront/Icon Name='play' %></span><% end_if %></a></li>
            <% end_loop %>
        </ul>
    <% end_if %>
</div>
<% if $SilverShopProductPart.JS && $SilverShopProduct.Images %><% include SilverShop/Storefront/Product/ProductZoom %><% end_if %>
