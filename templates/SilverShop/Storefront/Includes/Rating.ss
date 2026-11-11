<%-- Reusable rating stars atom (design .rating markup: a clipped dual-row SVG so
     fractional ratings render without extra assets). Args (pass one of Percent/Stars):
       Percent    — fill percentage 0–100 (e.g. $AverageRatingPercent)
       Stars      — integer 1–5 (e.g. a single review's $Rating); mapped to a percentage
       Value      — numeric label shown with ShowValue (e.g. 4.6)
       Count      — number of reviews (optional; shown as "(n)")
       ShowValue  — render the numeric value next to the stars
       ExtraClass — e.g. "rating--sm" / "rating--lg" --%>
<span class="rating<% if $ExtraClass %> $ExtraClass<% end_if %>">
    <% if $Stars %><span class="rating__stars" style="--rating:<% if $Stars >= 5 %>100<% else_if $Stars >= 4 %>80<% else_if $Stars >= 3 %>60<% else_if $Stars >= 2 %>40<% else %>20<% end_if %>%"><% else %><span class="rating__stars" style="--rating:{$Percent}%"><% end_if %>
        <svg class="rating__row rating__row--off" viewBox="0 0 125 24" aria-hidden="true" focusable="false"><use href="#i-star" x="0" width="24" height="24"/><use href="#i-star" x="25" width="24" height="24"/><use href="#i-star" x="50" width="24" height="24"/><use href="#i-star" x="75" width="24" height="24"/><use href="#i-star" x="100" width="24" height="24"/></svg>
        <svg class="rating__row rating__row--on" viewBox="0 0 125 24" preserveAspectRatio="xMinYMid slice" aria-hidden="true" focusable="false"><use href="#i-star" x="0" width="24" height="24"/><use href="#i-star" x="25" width="24" height="24"/><use href="#i-star" x="50" width="24" height="24"/><use href="#i-star" x="75" width="24" height="24"/><use href="#i-star" x="100" width="24" height="24"/></svg>
    </span>
    <% if $ShowValue %><span class="rating__value">$Value</span><% end_if %>
    <% if $Count %><span class="rating__count">($Count)</span><% end_if %>
    <span class="visually-hidden"><%t SilverShop\Storefront.RatedOutOf "Rated {value} out of 5" value=$Value %></span>
</span>
