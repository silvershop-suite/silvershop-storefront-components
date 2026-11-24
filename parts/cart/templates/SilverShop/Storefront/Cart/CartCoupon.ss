<%-- Discount codes, from silvershop/discounts. Scope: the cart page. --%>
<% if $CouponForm %>
    <details class="silvershop-cart-coupon" data-silvershop-cart-coupon<% if $CouponFormOpen %> open<% end_if %>>
        <summary class="silvershop-cart-coupon__title" data-silvershop-cart-key="coupon-title"><%t SilverShop\Storefront.DiscountCode "Discount code or gift card" %></summary>
        $CouponForm
        <% if $AppliedCoupons %>
            <ul class="silvershop-cart-coupon__codes" role="list">
                <% loop $AppliedCoupons %>
                    <li><% include SilverShop/Storefront/Icon Name='tag' %> <strong>$Code</strong>
                        <form method="post" action="$Link">
                            <input type="hidden" name="SecurityID" value="$SecurityID">
                            <input type="hidden" name="RemoveCodes[]" value="$Code">
                            <button class="silvershop-ui-link" type="submit" name="action_removeCoupon" value="1" data-silvershop-cart-key="coupon-remove"><%t SilverShop\Generic.Remove "Remove" %><span class="silvershop-ui-hidden-text"> $Code</span></button>
                        </form>
                    </li>
                <% end_loop %>
            </ul>
        <% end_if %>
    </details>
<% end_if %>
