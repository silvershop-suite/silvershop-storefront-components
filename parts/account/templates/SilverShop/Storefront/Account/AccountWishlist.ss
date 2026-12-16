<%-- The wishlist (silvershop-suite/wishlist) inside the account: share it, put everything in the cart, and the saved
     products as cards. The module's own action decides what there is. Scope: the account page with the module's
     answer. --%>
<% with $SilverShopAccount %>
    <% if $WishlistProducts %>
        <div class="silvershop-account-wishlist__actions">
            <% if $Up.AllowSharing && $Member.Wishlist.ShareLink %>
                <a class="silvershop-ui-button" href="$Member.Wishlist.ShareLink"><%t SilverShop\Storefront.ShareList "Share list" %></a>
            <% end_if %>
            <% if $Up.WishlistMoveAllLink %>
                <form class="silvershop-account-wishlist__moveall" method="post" action="$Up.WishlistMoveAllLink">
                    $Up.WishlistSecurityField
                    <button class="silvershop-ui-button silvershop-ui-button--primary" type="submit"><% include SilverShop/Storefront/Icon Name='cart' %> <%t SilverShop\Storefront.AddAllToCart "Add all to cart" %></button>
                </form>
            <% end_if %>
        </div>
        <% include SilverShop/Storefront/Card/ProductGrid Products=$WishlistProducts %>
    <% else %>
        <p class="silvershop-account__intro"><%t SilverShop\Storefront.WishlistEmpty "Your wishlist is empty." %></p>
    <% end_if %>
<% end_with %>
