<%-- Under the price: the colours as dots, with their names for a screen reader (silvershop-suite/colors), and lines such as
     "In-store pickup only" (CardPart.facts). Scope: a product. --%>
<% if $SilverShopCardColours %><% with $SilverShopCardColours %>
    <p class="silvershop-card__colours">
        <span class="silvershop-ui-hidden-text">$Text</span>
        <% loop $List %><% include SilverShop/Storefront/Swatch Colour=$Swatch %><% end_loop %>
        <% if $More %><span class="silvershop-card__more-colours" aria-hidden="true">+$More</span><% end_if %>
    </p>
<% end_with %><% end_if %>
<% loop $SilverShopCard.Lines %>
    <p class="silvershop-card__line silvershop-card__line--$Type">$Text</p>
<% end_loop %>
