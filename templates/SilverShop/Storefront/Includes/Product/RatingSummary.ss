<%-- PDP rating summary under the title (soft-dep: silvershop/reviews). Links down
     to the reviews section. Renders nothing until there is an approved review.
     Scope: a product. --%>
<% if $ModuleExists('silvershop-suite/reviews') && $HasReviews %>
    <div class="pdp__rating product-rating-summary">
        <% include SilverShop/Storefront/Includes/Rating Percent=$AverageRatingPercent, Value=$AverageRating, ShowValue=true %>
        <a href="#reviews"><%t SilverShop\Storefront.NReviews "{count} reviews" count=$RatingCount %></a>
    </div>
<% end_if %>
