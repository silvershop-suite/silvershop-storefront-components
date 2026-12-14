<%-- One badge on the image, at most: the first of CardPart.facts that is true (sold out, made to order, only a few left,
     sale). Scope: a product. --%>
<% if $SilverShopCard.Badge %><p class="silvershop-ui-badge silvershop-ui-badge--$SilverShopCard.Badge.Type silvershop-card__badge">$SilverShopCard.Badge.Label</p><% end_if %>
