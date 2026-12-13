<%-- One product, in a list. The whole card is clickable through the title's link. Nothing on it is about the visitor, so
     it can be cached. The image has the photo shape of the product (PhotoShape: a class, none for the stylesheet's
     square). Argument: Eager (the position; the first images load right away). Scope: a product. --%>
<li class="silvershop-card<% if $SilverShopCard.Badge %> silvershop-card--$SilverShopCard.Badge.Type<% end_if %><% if $SilverShopPhotoShape %> silvershop-card--$SilverShopPhotoShape<% end_if %>">
    <div class="silvershop-card__media">
        <% include SilverShop/Storefront/Card/ProductCardImage Eager=$Eager %>
        <% include SilverShop/Storefront/Card/ProductCardBadge %>
        <% include SilverShop/Storefront/Card/ProductCardExtra %>
    </div>
    <div class="silvershop-card__body">
        <h3 class="silvershop-card__title"><a class="silvershop-card__link" href="$Link">$Title</a></h3>
    </div>
    <div class="silvershop-card__price">
        <% if $SilverShopCard.HasPrice %><% include SilverShop/Storefront/Price Price=$SilverShopCard.Price, IsFrom=$SilverShopCard.IsFrom %><% end_if %>
    </div>
    <div class="silvershop-card__action">
        <% include SilverShop/Storefront/Card/ProductCardAction %>
    </div>
</li>
