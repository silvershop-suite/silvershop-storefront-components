<%-- Wishlist account section (silvershop/wishlist). Rendered by the module's
     `wishlist` AccountPageController action, so this template only exists / is
     reached when the module is installed. Reuses the theme's ProductCard include
     read-only for each saved product. Owner: account (F). --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>
</div>

<div class="container account">

    <% include SilverShop\Includes\AccountNavigation %>

    <div class="silvershop-account silvershop-account--wishlist">

        <section class="account-section" id="wishlist" aria-labelledby="wishlist-title">
            <div class="account-section__head">
                <div>
                    <span class="eyebrow"><%t SilverShop\Storefront.SavedForLater 'Saved for later' %></span>
                    <h1 class="silvershop-account__title" id="wishlist-title"><%t SilverShop\Storefront.Wishlist 'Wishlist' %> <% if $CurrentMember.Wishlist.Items %><span class="muted" style="font-weight:400">· {$CurrentMember.Wishlist.Items.Count}</span><% end_if %></h1>
                </div>
                <% if $CurrentMember.Wishlist.Items %>
                <div class="account-section__actions">
                    <% if $AllowSharing %>
                        <a class="btn btn--secondary btn--sm" href="$CurrentMember.Wishlist.ShareLink"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-external"/></svg> <%t SilverShop\Storefront.ShareList 'Share list' %></a>
                    <% end_if %>
                    <form class="silvershop-wishlist__moveall" method="post" action="$WishlistMoveAllLink">
                        $WishlistSecurityField
                        <button class="btn btn--sm" type="submit"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg> <%t SilverShop\Storefront.AddAllToCart 'Add all to cart' %></button>
                    </form>
                </div>
                <% end_if %>
            </div>

            <% if $CurrentMember.Wishlist.Items %>
                <ul class="product-grid">
                    <% loop $CurrentMember.Wishlist.Items %>
                        <% if $Product %>
                            <% with $Product %>
                                <% include SilverShop/Storefront/Includes/ProductCard %>
                            <% end_with %>
                        <% end_if %>
                    <% end_loop %>
                </ul>
            <% else %>
                <p class="silvershop-message silvershop-message--warning"><%t SilverShop\Storefront.WishlistEmpty 'Your wishlist is empty.' %></p>
            <% end_if %>
        </section>

    </div>
</div>
