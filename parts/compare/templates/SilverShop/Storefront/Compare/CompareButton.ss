<%-- Adds the product to the comparison, or takes it out: the block "compare" of the product page, and for a site's own buttons
     on the photo of a product card (ProductCardExtra.ss). A form, so it works without the script, and search engines don't
     follow it. A card that is kept for every visitor (silvershop-suite/card-cache) always starts as not chosen; the script
     sets it right. Arguments: IconOnly, ExtraClass (your own class on the button, instead of the part's look). Scope: a
     product. --%>
<% if $SilverShopCompareAddLink %>
    <form class="silvershop-compare-form" method="get" action="<% if $CardCacheBaking %>$SilverShopCompareAddLink<% else %>$SilverShopCompareLink<% end_if %>">
        <button class="<% if $ExtraClass %>$ExtraClass<% else_if $IconOnly %>silvershop-compare-button silvershop-compare-button--icon<% else %>silvershop-ui-button silvershop-compare-button<% end_if %>" type="submit" aria-pressed="<% if not $CardCacheBaking && $SilverShopIsCompared %>true<% else %>false<% end_if %>" data-silvershop-compare-toggle="$ID"><% include SilverShop/Storefront/Icon Name='compare' %><% include SilverShop/Storefront/Icon Name='check' %><span<% if $IconOnly %> class="silvershop-ui-hidden-text"<% end_if %>><%t SilverShop\Storefront.Compare "Compare" %></span><span class="silvershop-ui-hidden-text">: $Title</span></button>
    </form>
<% end_if %>
