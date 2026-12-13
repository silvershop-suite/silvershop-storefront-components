<%-- Reusable product card atom. Scope: a product (Link, Image, Title, Price, and
     — when their modules are installed — Brand, reviews, Colours, canPurchase/addLink).
     Reused by the home featured strip, the FeaturedProductsBlock, the PLP grid and the
     PDP related/upsell/recently-viewed strips. The image has the product's photo shape
     (PhotoShape: a class, cut to it by the server). Optional include args:
       QuickView=true  — render the quick-view (eye) button (PLP)
       Compact=true    — tighter card (recently-viewed strip)
     The quick-add is a real <form class="js-add-to-cart"> posting to the product's
     add-to-cart action: a plain no-JS POST that lands on the cart, which the sibling
     side-cart enhancement AJAX-intercepts to open the drawer. --%>
<li class="silvershop-product-card<% if not $canPurchase %> silvershop-product-card--soldout<% end_if %><% if $Compact %> silvershop-product-card--compact<% end_if %><% if $SilverShopPhotoShape %> silvershop-product-card--$SilverShopPhotoShape<% end_if %>">
    <div class="silvershop-product-card__media">
        <a class="silvershop-product-card__link" href="$Link" tabindex="-1" aria-hidden="true">
            <% if $SilverShopCardPhoto(600) %>
                <img class="silvershop-product-card__image" src="$SilverShopCardPhoto(600).URL" srcset="$SilverShopCardPhoto(300).URL 300w, $SilverShopCardPhoto(600).URL 600w, $SilverShopCardPhoto(900).URL 900w" sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 360px" alt="$Title.ATT" <% if $Eager && $Eager <= 3 %>loading="eager" fetchpriority="high"<% else %>loading="lazy"<% end_if %> width="$SilverShopCardPhoto(600).Width" height="$SilverShopCardPhoto(600).Height">
            <% else %>
                <span class="media media--1" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span>
            <% end_if %>
        </a>
        <% if not $canPurchase %>
            <div class="silvershop-product-card__badges"><span class="badge badge--soldout"><%t SilverShop\Storefront.SoldOut "Sold out" %></span></div>
        <% else_if $ProductStatusBadge %>
            <%-- Made-to-order / lead-time badge (silvershop/product-status). Precedence: sold-out replaces all,
                 then this status badge, then low-stock — still one badge per card (max two, stock last). --%>
            <div class="silvershop-product-card__badges"><span class="badge badge--leadtime">$ProductStatusBadge.Label</span></div>
        <% else_if $StorefrontStockBadge %>
            <%-- Low-stock badge (silvershop/stock): "Only N left" / "Last one" / generic "Low stock".
                 Promo badges would come first; stock is last, max two — sold-out above replaces all. --%>
            <div class="silvershop-product-card__badges"><span class="badge badge--stock">$StorefrontStockBadge.Label</span></div>
        <% end_if %>
        <% if $ModuleExists('silvershop/comparison') %>
            <%-- Compare toggle, an icon disc beside the wishlist heart. A real link to the module's
                 add/remove action so a no-JS click still toggles the session comparison; compare.js
                 intercepts it, fires the same call in the background and mirrors it into the tray. --%>
            <a class="icon-btn silvershop-product-card__compare" href="$CompareLink" data-compare-toggle data-product="$ID" data-title="$Title.ATT" data-href="$Link"<% if $Image %> data-img="$Image.Fill(96,96).URL"<% end_if %> data-action="<% if $Variations %>options<% else %>add<% end_if %>" data-add-url="$CompareAddLink" data-remove-url="$CompareRemoveLink" aria-pressed="<% if $CardCacheBaking %>false<% else_if $isCompared %>true<% else %>false<% end_if %>" aria-label="<%t SilverShop\Storefront.AddToCompareNamed "Add {title} to compare" title=$Title.ATT %>" data-label-add="<%t SilverShop\Storefront.AddToCompareNamed "Add {title} to compare" title=$Title.ATT %>" data-label-remove="<%t SilverShop\Storefront.RemoveFromCompareNamed "Remove {title} from compare" title=$Title.ATT %>"><svg class="icon" data-ic="off" aria-hidden="true" focusable="false"><use href="#i-compare"/></svg><svg class="icon" data-ic="on" aria-hidden="true" focusable="false"><use href="#i-check"/></svg></a>
        <% end_if %>
        <% if $StockAlertsEnabled %>
            <%-- Back-in-stock notify (silvershop/stock-alerts). On an out-of-stock tile the bell links to the
                 product's own notify form (the product part's back-in-stock block) so the grid carries no duplicate
                 form IDs and the control works with no JS. The $StockAlertsEnabled gate is per-product (feature on +
                 silvershop/stock installed + this product not purchasable). --%>
            <a class="icon-btn silvershop-product-card__notify" href="{$Link}#ProductAlertForm_SilverShopAlertForm" aria-label="<%t SilverShop\Storefront.NotifyWhenBackNamed "Notify me when {title} is back in stock" title=$Title.ATT %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bell"/></svg></a>
        <% end_if %>
        <% if $ModuleExists('silvershop-suite/wishlist') %>
            <%-- Wishlist heart. A real POST form so a no-JS click still toggles the wishlist (guest
                 session or member list) and lands back on the page; wishlist.js intercepts the click and
                 enhances it to an inline fetch with heart-fill + toast. Initial filled state comes from
                 the per-Product $InWishlist accessor (silvershop/wishlist 1.4.1, guest/member-aware). --%>
            <form class="silvershop-product-card__wishlist-form" method="post" action="$WishlistToggleLink">
                <% if not $CardCacheBaking %>$WishlistSecurityField<% end_if %>
                <input type="hidden" name="ProductID" value="$ID">
                <button class="icon-btn silvershop-product-card__wishlist" type="submit" data-wishlist data-product-id="$ID" aria-pressed="<% if $CardCacheBaking %>false<% else_if $InWishlist %>true<% else %>false<% end_if %>" aria-label="<%t SilverShop\Storefront.SaveNamedToWishlist "Save {title} to wishlist" title=$Title.ATT %>" data-label-added="<%t SilverShop\Storefront.AddedToWishlist "Added to wishlist" %>" data-label-removed="<%t SilverShop\Storefront.RemovedFromWishlist "Removed from wishlist" %>" data-label-error="<%t SilverShop\Storefront.WishlistError "Could not update your wishlist" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-heart"/></svg></button>
            </form>
        <% end_if %>
        <% if $QuickView %>
            <button class="icon-btn silvershop-product-card__view" type="button" data-quickview data-qv-url="$QuickViewLink" aria-label="<%t SilverShop\Storefront.QuickViewNamed "Quick view: {title}" title=$Title.ATT %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-eye"/></svg></button>
        <% end_if %>
        <% if $canPurchase %>
            <form class="silvershop-product-card__form js-add-to-cart" method="post" action="$addLink" data-silvershop-cart-add="$Title.ATT">
                <button class="btn btn--sm silvershop-product-card__quick" type="submit"><%t SilverShop\Storefront.QuickAdd "Quick add" %></button>
            </form>
        <% end_if %>
    </div>
    <div class="silvershop-product-card__body">
        <% if $ModuleExists('silvershop-suite/brands') && $Brand %><p class="silvershop-product-card__brand">$Brand.Title.XML</p><% end_if %>
        <h3 class="silvershop-product-card__title"><a class="silvershop-product-card__title-link" href="$Link">$Title.XML</a></h3>
        <% if $ModuleExists('silvershop-suite/reviews') && $HasReviews %>
            <div class="silvershop-product-card__meta"><% include SilverShop/Storefront/Includes/Rating Percent=$AverageRatingPercent, Value=$AverageRating, Count=$RatingCount, ShowValue=true, ExtraClass='rating--sm' %></div>
        <% end_if %>
        <% include SilverShop/Storefront/Includes/PriceTag %>
        <% if $ModuleExists('silvershop-suite/colors') && $Colours %>
            <ul class="silvershop-product-card__swatches" aria-label="<%t SilverShop\Storefront.Colours "Colours" %>"><% loop $Colours %><% if $Swatch %><li class="silvershop-product-card__swatch" style="--swatch: $Swatch"></li><% end_if %><% end_loop %></ul>
        <% end_if %>
    </div>
</li>
