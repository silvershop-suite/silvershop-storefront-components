<%-- The button of silvershop-suite/wishlist, as the module shows it. It says whether this visitor saved the product, so a site
     that caches its pages for everybody leaves this block out. The address is the whole one: the module's own only works on
     a site with a base tag. With the script the page stays as it is, and the line at the end says what happened. Scope: the
     product page. --%>
<% if $SilverShopProductHasTemplate('SilverShop/Wishlist/Includes/WishlistButton') %>
    <div class="silvershop-product-wishlist" data-silvershop-product-wishlist><% include SilverShop\Wishlist\WishlistButton WishlistLink=$WishlistToggleLink %></div>
    <p class="silvershop-ui-hidden-text" role="status" data-silvershop-product-wishlist-status data-saved="<%t SilverShop\Storefront.AddedToWishlist "Added to wishlist" %>" data-removed="<%t SilverShop\Storefront.RemovedFromWishlist "Removed from wishlist" %>"></p>
<% end_if %>
