<%-- One product, in a list. The whole card is clickable through the title's link. Nothing on it is about the visitor, so
     it can be cached (CardPart: change CardPart::TEMPLATE_VERSION with this file). The image has the photo shape of the
     product (PhotoShape: a class, none for the stylesheet's square). Argument: Eager (the position; the first images load
     right away). Scope: a product. --%>
<li class="silvershop-card<% if $SilverShopCard.Badge %> silvershop-card--$SilverShopCard.Badge.Type<% end_if %><% if $SilverShopPhotoShape %> silvershop-card--$SilverShopPhotoShape<% end_if %>">
    <div class="silvershop-card__media">
        <% include SilverShop/Storefront/Card/ProductCardImage Eager=$Eager %>
        <% include SilverShop/Storefront/Card/ProductCardBadge %>
        <% include SilverShop/Storefront/Card/ProductCardExtra %>
    </div>
    <div class="silvershop-card__body">
        <% if $SilverShopCardBrand %><p class="silvershop-card__brand">$SilverShopCardBrand</p><% end_if %>
        <h3 class="silvershop-card__title"><a class="silvershop-card__link" href="$Link">$Title</a></h3>
        <% if $SilverShopRating %><p class="silvershop-card__rating"><% include SilverShop/Storefront/ReviewStars Rating=$SilverShopRating, Compact=true %></p><% end_if %>
    </div>
    <div class="silvershop-card__price">
        <% if $SilverShopCard.HasPrice %><% include SilverShop/Storefront/Price Price=$SilverShopCard.Price, IsFrom=$SilverShopCard.IsFrom, Unit=$SilverShopCard.Unit, OldPrice=$SilverShopCard.OldPrice %><% end_if %>
    </div>
    <div class="silvershop-card__details">
        <% include SilverShop/Storefront/Card/ProductCardDetails %>
    </div>
    <div class="silvershop-card__action">
        <% include SilverShop/Storefront/Card/ProductCardAction %>
    </div>
</li>
