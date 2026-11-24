<%-- The coupon form of silvershop/discounts: the code and the apply button. Applied codes are listed below it, each with
     its own remove form (CartCoupon.ss), so the module's checkbox list isn't shown. Scope: the form. --%>
<form $AttributesHTML>
    <% loop $HiddenFields %>$Field<% end_loop %>
    <% loop $VisibleFields %><% if $Name != 'RemoveCodes' %>
        <div class="silvershop-cart-coupon__row">
            <label class="silvershop-ui-hidden-text" for="$ID"><%t SilverShop\Storefront.DiscountCode "Discount code or gift card" %></label>
            <input class="silvershop-ui-input" type="text" id="$ID" name="$Name" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="{$ID}_error"<% if $Message %> aria-invalid="true"<% end_if %> data-silvershop-cart-key="coupon">
            <button class="silvershop-ui-button" type="submit" name="action_applyCoupon" value="1" data-silvershop-cart-key="coupon-apply"><%t SilverShop\Storefront.Apply "Apply" %></button>
        </div>
        <p class="silvershop-cart-coupon__error" id="{$ID}_error" role="alert" data-silvershop-cart-coupon-error<% if not $Message %> hidden<% end_if %>>$Message</p>
    <% end_if %><% end_loop %>
</form>
