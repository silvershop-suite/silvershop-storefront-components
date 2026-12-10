<%-- PDP buy panel (right column). Scope: the product page. Composes the design's
     buy-box: brand, title, rating, price, short lede, the real add-to-cart form
     ($Form = core AddProductForm / VariationForm, shown with Includes/Product/AddProductForm
     and carrying js-add-to-cart),
     descriptive colours, stock line, trust strip, a shipping accordion and the SKU. --%>
<div class="pdp__buy">
    <div class="pdp__head">
        <% include SilverShop/Storefront/Includes/Product/Brand %>
        <h1>$Title.XML</h1>
        <% include SilverShop/Storefront/Includes/Product/RatingSummary %>
        <% include SilverShop/Storefront/Includes/PriceTag Size='lg', ShowNote=true %>
        <% if $MetaDescription %><p class="lede">$MetaDescription.XML</p><% end_if %>
        <% if not $canPurchase %>
            <%-- Availability moved up under the price (replaces core's red "cannot be purchased" message). --%>
            <p class="stock stock--out pdp__availability" role="status"><span class="stock__dot" aria-hidden="true"></span><span><strong><%t SilverShop\Storefront.SoldOut "Sold out" %></strong></span></p>
        <% end_if %>
    </div>

    <% if $canPurchase %>
        <% if $IsDecimalQuantity %>
            <%-- Decimal "sold by measure" products get a fractional input (silvershop-suite/decimal-quantity). --%>
            <% include SilverShop/Storefront/Includes/Product/DecimalBuyForm %>
        <% else %>
            $Form.setTemplate('SilverShop/Storefront/Includes/Product/AddProductForm')
        <% end_if %>
    <% else %>
        <%-- Out-of-stock buy box: no qty / Add to cart. With silvershop/stock-alerts installed and this product
             out of stock ($StockAlertsEnabled), the primary slot becomes "Notify me when it's back" (btn--notify /
             #i-bell) disclosing the design-fixed .silvershop-stock-alert form below, and the wishlist drops to
             icon-only. Without the module the gate is false and we fall back to today's plain "Sold out" primary +
             labelled "save for when it's back" wishlist + the in-stock note. --%>
        <div class="pdp__actions pdp__actions--oos">
            <% if $StockAlertsEnabled %>
                <button class="btn btn--lg btn--notify" type="button" data-notify-toggle aria-expanded="<% if $StockAlertFlash %>true<% else %>false<% end_if %>" aria-controls="notify-form"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bell"/></svg> <%t SilverShop\Storefront.NotifyMeBack "Notify me when it's back" %></button>
            <% else %>
                <button class="btn btn--lg btn--soldout" type="button" disabled><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-x-circle"/></svg> <%t SilverShop\Storefront.SoldOut "Sold out" %></button>
            <% end_if %>
            <% if $StorefrontHasWishlist %>
                <form class="pdp__oos-wish" method="post" action="$WishlistToggleLink">
                    $WishlistSecurityField
                    <input type="hidden" name="ProductID" value="$ID">
                    <button class="btn btn--secondary btn--lg btn--wish<% if not $StockAlertsEnabled %> btn--wish--labelled<% end_if %>" type="submit" data-wishlist data-product-id="$ID" aria-pressed="<% if $InWishlist %>true<% else %>false<% end_if %>" aria-label="<%t SilverShop\Storefront.SaveToWishlist "Save to wishlist" %>" data-label-added="<%t SilverShop\Storefront.AddedToWishlist "Added to wishlist" %>" data-label-removed="<%t SilverShop\Storefront.RemovedFromWishlist "Removed from wishlist" %>" data-label-error="<%t SilverShop\Storefront.WishlistError "Could not update your wishlist" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-heart"/></svg><% if not $StockAlertsEnabled %> <%t SilverShop\Storefront.SaveForWhenBack "Save for when it's back" %><% end_if %></button>
                </form>
            <% end_if %>
            <% if $ModuleExists('silvershop/comparison') %>
                <a class="btn btn--secondary btn--lg btn--compare" href="$CompareLink" data-compare-toggle data-product="$ID" data-title="$Title.ATT" data-href="$Link"<% if $Image %> data-img="$Image.Fill(96,96).URL"<% end_if %> data-action="<% if $Variations %>options<% else %>add<% end_if %>" data-add-url="$CompareAddLink" data-remove-url="$CompareRemoveLink" aria-pressed="<% if $isCompared %>true<% else %>false<% end_if %>" aria-label="<%t SilverShop\Storefront.AddToCompare "Add to compare" %>" data-label-add="<%t SilverShop\Storefront.AddToCompare "Add to compare" %>" data-label-remove="<%t SilverShop\Storefront.RemoveFromCompare "Remove from compare" %>"><svg class="icon" data-ic="off" aria-hidden="true" focusable="false"><use href="#i-compare"/></svg><svg class="icon" data-ic="on" aria-hidden="true" focusable="false"><use href="#i-check"/></svg> <%t SilverShop\Storefront.Compare "Compare" %></a>
            <% end_if %>
        </div>
        <% if $StockAlertsEnabled %>
            <% include SilverShop/Storefront/Includes/Product/NotifyForm %>
        <% else %>
            <p class="pdp__oos-note"><%t SilverShop\Storefront.OosNote "Save it to your wishlist to keep an eye on the price and availability — and browse what's in stock in the meantime." %></p>
        <% end_if %>
    <% end_if %>

    <% include SilverShop/Storefront/Includes/Product/Colors %>

    <% if $canPurchase %>
        <% if $ProductStatusBadge %>
            <%-- Made-to-order / lead-time line (silvershop/product-status): "Made to order — ships in 2-3 weeks".
                 Orderable-with-delay, so it sits in the purchasable branch and takes precedence over low-stock. --%>
            <p class="stock stock--leadtime" role="status"><span class="stock__dot" aria-hidden="true"></span><span><strong>$ProductStatusBadge.Label</strong><% if $ProductStatusBadge.LeadTime %> &mdash; $ProductStatusBadge.LeadTime.XML<% end_if %></span></p>
        <% else_if $StorefrontStockBadge %>
            <%-- Low-stock sentence (same level as the card badge): "Only N left — order soon". --%>
            <p class="stock stock--low"><span class="stock__dot" aria-hidden="true"></span><span><strong>$StorefrontStockBadge.Label</strong> &mdash; <%t SilverShop\Storefront.OrderSoon "order soon" %></span></p>
        <% else %>
            <p class="stock"><span class="stock__dot" aria-hidden="true"></span><span><strong><%t SilverShop\Storefront.InStock "In stock" %></strong></span></p>
        <% end_if %>
    <% end_if %>

    <%-- Price-drop "Watch price" row (silvershop/stock-alerts v2): a tertiary row at the foot of the IN-STOCK
         buy box only (OOS keeps the back-in-stock bell above). Gated on the module's price-drop switch. --%>
    <% if $canPurchase && $PriceDropAlertsEnabled %>
        <% include SilverShop/Storefront/Includes/Product/WatchPriceForm %>
    <% end_if %>

    <%-- Pickup-only / not-shippable notice (silvershop/shippability): "in-store pickup only — can't be shipped". --%>
    <% if $ModuleExists('silvershop-suite/shippability') %><% include SilverShop/Shippability/Includes/PickupOnlyNotice %><% end_if %>

    <% include SilverShop/Storefront/Includes/Product/Downloads %>

    <% include SilverShop/Storefront/Includes/Product/Trust %>

    <div>
        <details class="accordion" open>
            <summary class="accordion__summary"><%t SilverShop\Storefront.ShippingReturns "Shipping & returns" %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg></summary>
            <div class="accordion__body"><p><%t SilverShop\Storefront.ShippingReturnsBody "Ships in recyclable packaging. Free returns within 30 days — we repair before we replace." %></p></div>
        </details>
    </div>

    <% if $InternalItemID %><p class="pdp__sku"><%t SilverShop\Storefront.Sku "SKU" %> $InternalItemID.XML</p><% end_if %>
</div>
