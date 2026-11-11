<%-- PDP reviews (soft-dep: silvershop/reviews). Design .product-reviews layout:
     a summary column (average, star row, rating breakdown, write-a-review CTA) and a
     list column (verified reviews with pros/cons, photos, helpful votes, pagination)
     plus the review form. Renders nothing without the module / when reviews are off.
     Scope: a product. --%>
<% if $ModuleExists('silvershop-suite/reviews') && $ReviewsEnabled %>
<section class="block block--tint" id="reviews" aria-labelledby="reviews-title">
    <div class="container">
        <div class="product-reviews">
            <div class="product-reviews__summary">
                <span class="eyebrow"><%t SilverShop\Storefront.Reviews "Reviews" %></span>
                <h2 class="h3" id="reviews-title"><%t SilverShop\Storefront.WhatCustomersSay "What customers say" %></h2>
                <% if $HasReviews %>
                    <div class="product-reviews__avg" aria-hidden="true">$AverageRating</div>
                    <% include SilverShop/Storefront/Includes/Rating Percent=$AverageRatingPercent, Value=$AverageRating, ExtraClass='rating--lg' %>
                    <p class="product-reviews__count"><%t SilverShop\Storefront.BasedOnReviews "Based on {count} reviews" count=$RatingCount %></p>
                    <ol class="product-reviews__breakdown" aria-label="<%t SilverShop\Storefront.RatingBreakdown "Rating breakdown" %>">
                        <% loop $RatingBreakdown %>
                            <li><button type="button"><span>$Stars&starf;</span><span class="product-reviews__bar"><span class="product-reviews__bar-fill" style="--pct:{$Percent}%"></span></span><span>$Count</span></button></li>
                        <% end_loop %>
                    </ol>
                <% else %>
                    <p class="product-reviews__count"><%t SilverShop\Storefront.NoReviewsYet "No reviews yet — be the first." %></p>
                <% end_if %>
                <% if $CanReview %><a class="btn btn--secondary" href="#write-review"><%t SilverShop\Storefront.WriteReview "Write a review" %></a><% end_if %>
            </div>

            <div>
                <% if $HasReviews %>
                    <ol class="product-reviews__list">
                        <% loop $PaginatedReviews %>
                            <li class="review">
                                <div class="review__head">
                                    <div>
                                        <% include SilverShop/Storefront/Includes/Rating Stars=$Rating, Value=$Rating %>
                                        <% if $Title %><h3 class="review__title">$Title.XML</h3><% end_if %>
                                    </div>
                                    <time class="small muted" datetime="$Created.Rfc3339">$Created.Nice</time>
                                </div>
                                <div class="review__meta">
                                    <span class="review__author"><span class="avatar" aria-hidden="true">$AuthorName.LimitCharacters(1,'')</span>$AuthorName.XML</span>
                                    <% if $Verified %><span class="badge badge--verified"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"/></svg> <%t SilverShop\Storefront.VerifiedPurchase "Verified purchase" %></span><% end_if %>
                                </div>
                                <div class="review__body">$Content</div>
                                <% if $HasPoints %>
                                    <ul class="review__points">
                                        <% loop $ProsList %><li class="review__point review__point--pro"><span class="review__point-mark" aria-hidden="true">+</span><span>$Text.XML</span></li><% end_loop %>
                                        <% loop $ConsList %><li class="review__point review__point--con"><span class="review__point-mark" aria-hidden="true">&minus;</span><span>$Text.XML</span></li><% end_loop %>
                                    </ul>
                                <% end_if %>
                                <% if $HasImages %>
                                    <div class="review__photos" aria-label="<%t SilverShop\Storefront.CustomerPhotos "Customer photos" %>">
                                        <% loop $Images %><% if $Thumbnail %>$Thumbnail<% end_if %><% end_loop %>
                                    </div>
                                <% end_if %>
                                <% if $VotesEnabled %>
                                    <div class="review__helpful"><%t SilverShop\Storefront.HelpfulQ "Helpful?" %>
                                        <form method="post" action="$VoteLink('up')" class="review__vote-form">$VoteSecurityField<button class="review__vote" type="submit"><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-thumb"/></svg> <%t SilverShop\Storefront.Yes "Yes" %> · $HelpfulUp</button></form>
                                        <form method="post" action="$VoteLink('down')" class="review__vote-form">$VoteSecurityField<button class="review__vote" type="submit"><%t SilverShop\Storefront.No "No" %> · $HelpfulDown</button></form>
                                    </div>
                                <% end_if %>
                            </li>
                        <% end_loop %>
                    </ol>

                    <% with $PaginatedReviews %>
                        <% if $MoreThanOnePage %>
                            <nav class="pagination" aria-label="<%t SilverShop\Storefront.ReviewsPages "Reviews pages" %>">
                                <% if $NotFirstPage %><a class="pagination__prev" href="{$PrevLink}#reviews" rel="prev"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.Previous "Previous" %></a><% end_if %>
                                <% loop $PaginationSummary(4) %>
                                    <% if $CurrentBool %><a class="pagination__page" aria-current="page" href="#reviews">$PageNum</a><% else_if $Link %><a class="pagination__page" href="{$Link}#reviews">$PageNum</a><% else %><span class="pagination__ellipsis" aria-hidden="true">&hellip;</span><% end_if %>
                                <% end_loop %>
                                <% if $NotLastPage %><a class="pagination__next" href="{$NextLink}#reviews" rel="next"><%t SilverShop\Storefront.Next "Next" %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-right"/></svg></a><% end_if %>
                            </nav>
                        <% end_if %>
                    <% end_with %>
                <% end_if %>

                <% if $CanReview %>
                    <div class="product-reviews__form" id="write-review">
                        <h3 class="h4"><%t SilverShop\Storefront.WriteReview "Write a review" %></h3>
                        $ReviewForm
                        <% include SilverShop\Reviews\ReviewRatingStars %>
                    </div>
                <% else_if $ReviewGateMessage %>
                    <p class="small muted">$ReviewGateMessage</p>
                <% end_if %>
            </div>
        </div>
    </div>
</section>
<% end_if %>
