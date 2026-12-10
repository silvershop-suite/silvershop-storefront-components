<%-- The reviews and questions of silvershop-suite/reviews, as the module shows them. Its data for search engines is left out:
     that is a second product with nothing but a rating, and ProductData has the rating. Scope: the product page. --%>
<% if $SilverShopProductHasTemplate('SilverShop/Reviews/Includes/ProductReviews') %><% if $ReviewsEnabled || $QnaEnabled %>
    <div class="silvershop-product-reviews"><% include SilverShop\Reviews\ProductReviews ReviewsSchemaOrg='' %></div>
<% end_if %><% end_if %>
