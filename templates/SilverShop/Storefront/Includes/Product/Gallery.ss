<%-- PDP gallery (left column). Scope: the product page. With silvershop/product-gallery
     installed and media present, renders the main stage + a thumbnail rail (enhanced by the
     theme gallery JS: thumb→main swap, video mount, zoom/lightbox, keyboard, reduced-motion).
     Loops $AllMedia (images + consent-gated YouTube/Vimeo embeds); image rows render exactly as
     before. The main <img data-gallery-main> is kept for images (the buy bar mirrors its src);
     videos mount into [data-gallery-video] on demand. Falls back to the core product Image, then
     to a placeholder. No-JS: image thumbnails work via the lightbox the JS builds; the main image
     stays usable. --%>
<div class="product-gallery" data-gallery>
    <% if $ModuleExists('silvershop-suite/product-gallery') && $AllMedia && $AllMedia.Count %>
        <div class="product-gallery__main">
            <% with $AllMedia.First %>
                <img class="product-gallery__main-image<% if $IsEmbed %> is-hidden<% end_if %>" src="<% if $IsEmbed %>$Poster.FitMax(1000,1000).URL<% else %>$Image.FitMax(1000,1000).URL<% end_if %>" alt="$Title.ATT" data-gallery-main>
            <% end_with %>
            <div class="product-gallery__video"<% if not $AllMedia.First.IsEmbed %> hidden<% end_if %> data-gallery-video></div>
            <button class="icon-btn product-gallery__zoom" type="button" data-lightbox-open aria-label="<%t SilverShop\Storefront.OpenGallery "Open image gallery" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-zoom"/></svg></button>
            <% if not $canPurchase %><span class="badge badge--soldout product-gallery__badge"><%t SilverShop\Storefront.SoldOut "Sold out" %></span><% end_if %>
        </div>
        <% if $AllMedia.Count > 1 %>
            <ul class="product-gallery__grid" aria-label="<%t SilverShop\Storefront.ProductImages "Product images" %>">
                <% loop $AllMedia %>
                    <li class="product-gallery__item">
                        <button class="product-gallery__thumb<% if $First %> is-current<% end_if %>" type="button" aria-pressed="<% if $First %>true<% else %>false<% end_if %>" data-kind="$Kind" data-large="<% if $IsImage %>$Image.FitMax(1000,1000).URL<% end_if %>" data-embed-src="$EmbedSrc.ATT" data-poster="<% if $Poster %>$Poster.FitMax(1000,1000).URL<% end_if %>" data-caption="$Title.ATT">
                            <% if $Thumbnail %>
                                <img src="$Thumbnail.Fill(240,240).URL" alt="" loading="lazy">
                            <% else %>
                                <span class="media media--1" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span>
                            <% end_if %>
                            <% if $IsVideo %><span class="product-gallery__play-badge"><svg class="icon icon--fill" aria-hidden="true" focusable="false"><use href="#i-play"/></svg></span><% end_if %>
                        </button>
                    </li>
                <% end_loop %>
            </ul>
        <% end_if %>
    <% else_if $Image %>
        <div class="product-gallery__main">
            <img class="product-gallery__main-image" src="$Image.FitMax(1000,1000).URL" alt="$Title.ATT" data-gallery-main>
            <% if not $canPurchase %><span class="badge badge--soldout product-gallery__badge"><%t SilverShop\Storefront.SoldOut "Sold out" %></span><% end_if %>
        </div>
    <% else %>
        <div class="product-gallery__main">
            <span class="media media--1" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span>
        </div>
    <% end_if %>
</div>
