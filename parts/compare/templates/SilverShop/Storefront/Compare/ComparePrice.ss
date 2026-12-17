<%-- The price as on the product card. Scope: a product. --%>
<% if $SilverShopCard.HasPrice %><% include SilverShop/Storefront/Price Price=$SilverShopCard.Price, IsFrom=$SilverShopCard.IsFrom, Unit=$SilverShopCard.Unit, OldPrice=$SilverShopCard.OldPrice %><% end_if %>
