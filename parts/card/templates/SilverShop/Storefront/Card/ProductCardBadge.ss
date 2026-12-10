<%-- One badge on the image, at most. Scope: a product. --%>
<% if $SilverShopCard.Badge %><p class="silvershop-ui-badge silvershop-ui-badge--$SilverShopCard.Badge.Type silvershop-card__badge">$SilverShopCard.Badge.Label</p><% end_if %>
