<%-- The average of the approved reviews (silvershop-suite/reviews), with a link when the reviews are on the page. Scope: the
     product page. --%>
<p class="silvershop-product-rating">
    <% if $SilverShopProductHasBlock('reviews') %>
        <a class="silvershop-product-rating__link" href="#reviews"><% include SilverShop/Storefront/ReviewStars Rating=$SilverShopRating %></a>
    <% else %>
        <% include SilverShop/Storefront/ReviewStars Rating=$SilverShopRating %>
    <% end_if %>
</p>
