<%-- Product cards in 1 to 4 columns, by the space there is. Argument: Products (a list). What the cards need is asked once
     for the whole list (SilverShopCards). The stylesheets are loaded here and not by the card, so a card can be cached:
     with silvershop-suite/card-cache, when its card_template is this part's card. Also for a site's own templates:
     <% include SilverShop/Storefront/Card/ProductGrid Products=$FeaturedProducts %> --%>
<% if $SilverShopCardPart.CSS %>
    <% require css("silvershop-suite/storefront-components:parts/base/client/base.css") %>
    <% require css("silvershop-suite/storefront-components:parts/card/client/card.css") %>
<% end_if %>
<div class="silvershop-ui silvershop-card-grid">
    <ul class="silvershop-card-grid__list" role="list">
        <% if $SilverShopCardPart.Cache %>
            <% loop $SilverShopCards($Products) %>$CachedCard($Pos)<% end_loop %>
        <% else %>
            <% loop $SilverShopCards($Products) %><% include SilverShop/Storefront/Card/ProductCard Eager=$Pos %><% end_loop %>
        <% end_if %>
    </ul>
</div>
