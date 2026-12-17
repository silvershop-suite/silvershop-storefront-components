<%-- Stars, filled up to the average, and the number of reviews. Arguments: Rating ($SilverShopRating of a product),
     Compact (only the stars and the number, for a card; the rest is read out), ShowValue (with Compact: the average too). --%>
<% if $Rating %><span class="silvershop-ui-rating">
    <svg class="silvershop-ui-rating__stars" viewBox="0 0 120 24" aria-hidden="true" focusable="false"><path class="silvershop-ui-rating__empty" d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M36 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M60 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M84 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M108 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/><svg width="$Rating.Filled" height="24"><path class="silvershop-ui-rating__filled" d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M36 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M60 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M84 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z M108 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg></svg>
    <% if not $Compact || $ShowValue %><span class="silvershop-ui-rating__value" aria-hidden="true">$Rating.Value</span><% end_if %>
    <span class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.RatedOutOf "Rated {value} out of 5" value=$Rating.Value %></span>
    <% if $Compact %>
        <span class="silvershop-ui-rating__count" aria-hidden="true">($Rating.Count)</span>
        <span class="silvershop-ui-hidden-text"><%t SilverShop\Reviews.SummaryCount "{count} review|{count} reviews" count=$Rating.Count %></span>
    <% else %>
        <span class="silvershop-ui-rating__count"><%t SilverShop\Reviews.SummaryCount "{count} review|{count} reviews" count=$Rating.Count %></span>
    <% end_if %>
</span><% end_if %>
