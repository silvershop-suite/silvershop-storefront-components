<%-- Quick-view BODY fragment (silvershop-suite/storefront). Server-rendered by
     StorefrontQuickViewController through the product's own ProductController and
     injected into the PLP quick-view modal by shop.js (initQuickView). Mirrors the
     PDP buy box — the same themed $Form (variation selects + qty stepper + the
     wishlist/compare actions built into AddProductForm.ss) and the same stock line —
     trimmed for the popup (no trust strip / accordion / downloads). The form action
     points at the product's own PDP, so the sibling side-cart AJAX-intercepts an add
     from the modal exactly as it does from a product card. Media is cloned client-side
     by shop.js, so this fragment is body-only. --%>
<div class="quickview__head">
    <% include SilverShop/Storefront/Includes/Product/Brand %>
    <h3 class="quickview__title">$Title.XML</h3>
    <% include SilverShop/Storefront/Includes/Product/RatingSummary %>
    <% include SilverShop/Storefront/Includes/PriceTag Size='lg', ShowNote=true %>
    <% if $MetaDescription %>
        <p class="quickview__lede">$MetaDescription.XML</p>
    <% else_if $Content %>
        <p class="quickview__lede">$Content.Summary(28)</p>
    <% end_if %>
</div>

<% if $canPurchase %>
    <%-- The themed $Form already carries the variation dropdowns, the quantity stepper
         and the wishlist + compare actions (Includes/Product/AddProductForm). --%>
    <% if $IsDecimalQuantity %>
        <% include SilverShop/Storefront/Includes/Product/DecimalBuyForm %>
    <% else %>
        $Form.setTemplate('SilverShop/Storefront/Includes/Product/AddProductForm')
    <% end_if %>

    <% if $ProductStatusBadge %>
        <p class="stock stock--leadtime" role="status"><span class="stock__dot" aria-hidden="true"></span><span><strong>$ProductStatusBadge.Label</strong><% if $ProductStatusBadge.LeadTime %> &mdash; $ProductStatusBadge.LeadTime.XML<% end_if %></span></p>
    <% else_if $StorefrontStockBadge %>
        <p class="stock stock--low"><span class="stock__dot" aria-hidden="true"></span><span><strong>$StorefrontStockBadge.Label</strong> &mdash; <%t SilverShop\Storefront.OrderSoon "order soon" %></span></p>
    <% else %>
        <p class="stock"><span class="stock__dot" aria-hidden="true"></span><span><strong><%t SilverShop\Storefront.InStock "In stock" %></strong></span></p>
    <% end_if %>
<% else %>
    <%-- Out of stock: no buy form, so surface the wishlist action explicitly (the form's
         built-in one isn't rendered). Mirrors BuyBox's OOS wishlist control. --%>
    <p class="stock stock--out" role="status"><span class="stock__dot" aria-hidden="true"></span><span><strong><%t SilverShop\Storefront.SoldOut "Sold out" %></strong></span></p>
    <% if $StorefrontHasWishlist %>
        <form class="quickview__wish" method="post" action="$WishlistToggleLink">
            $WishlistSecurityField
            <input type="hidden" name="ProductID" value="$ID">
            <button class="btn btn--secondary btn--lg btn--wish btn--wish--labelled" type="submit" data-wishlist data-product-id="$ID" aria-pressed="<% if $InWishlist %>true<% else %>false<% end_if %>" aria-label="<%t SilverShop\Storefront.SaveToWishlist "Save to wishlist" %>" data-label-added="<%t SilverShop\Storefront.AddedToWishlist "Added to wishlist" %>" data-label-removed="<%t SilverShop\Storefront.RemovedFromWishlist "Removed from wishlist" %>" data-label-error="<%t SilverShop\Storefront.WishlistError "Could not update your wishlist" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-heart"/></svg> <%t SilverShop\Storefront.SaveForWhenBack "Save for when it's back" %></button>
        </form>
    <% end_if %>
<% end_if %>

<a class="quickview__link" href="$Link"><%t SilverShop\Storefront.ViewFullDetails "View full details" %> <svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-arrow-right"/></svg></a>
