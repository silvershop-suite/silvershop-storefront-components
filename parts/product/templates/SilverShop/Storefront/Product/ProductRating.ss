<%-- The average of the approved reviews (silvershop-suite/reviews), with a link when the reviews are on the page. The whole
     address: a bare #reviews goes to the home page on a site with a base tag. Scope: the product page. --%>
<p class="silvershop-product-rating">
    <% if $SilverShopProductHasBlock('reviews') %>
        <a class="silvershop-product-rating__link" href="{$Link}#reviews" data-silvershop-product-jump="reviews"><% include SilverShop/Storefront/ReviewStars Rating=$SilverShopRating %></a>
    <% else %>
        <% include SilverShop/Storefront/ReviewStars Rating=$SilverShopRating %>
    <% end_if %>
</p>
