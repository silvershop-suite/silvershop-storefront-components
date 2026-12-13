<%-- The product for search engines, as the page opens; nothing of it is visible. Scope: the product page. --%>
<% if $SilverShopProduct.Data %><% with $SilverShopProduct.Data %>
    <div itemscope itemtype="https://schema.org/Product">
        <meta itemprop="name" content="$Up.Title.ATT">
        <link itemprop="url" href="$URL.ATT">
        <% loop $Images %><link itemprop="image" href="$URL.ATT"><% end_loop %>
        <% if $Description %><meta itemprop="description" content="$Description.ATT"><% end_if %>
        <% if $Up.SilverShopProduct.Code %><meta itemprop="sku" content="$Up.SilverShopProduct.Code.ATT"><% end_if %>
        <% if $Rating %>
            <div itemprop="aggregateRating" itemscope itemtype="https://schema.org/AggregateRating">
                <meta itemprop="ratingValue" content="$Rating.Average">
                <meta itemprop="reviewCount" content="$Rating.Count">
            </div>
        <% end_if %>
        <% if $Offer %><% with $Offer %>
            <div itemprop="offers" itemscope itemtype="https://schema.org/<% if $HighestPrice %>AggregateOffer<% else %>Offer<% end_if %>">
                <% if $HighestPrice %>
                    <meta itemprop="lowPrice" content="$Price">
                    <meta itemprop="highPrice" content="$HighestPrice">
                    <% if $Count %><meta itemprop="offerCount" content="$Count"><% end_if %>
                <% else %>
                    <meta itemprop="price" content="$Price">
                <% end_if %>
                <meta itemprop="priceCurrency" content="$Currency">
                <% if $Availability %><link itemprop="availability" href="https://schema.org/$Availability"><% end_if %>
            </div>
        <% end_with %><% end_if %>
    </div>
<% end_with %><% end_if %>
