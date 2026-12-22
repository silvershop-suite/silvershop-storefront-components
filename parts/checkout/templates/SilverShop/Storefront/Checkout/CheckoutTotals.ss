<%-- Sub-total, the order's other lines (shipping, discount, tax) and the total. Scope: the checkout page (or Cart=$Order, for a
     placed order). --%>
<dl class="silvershop-ui-totals silvershop-checkout-totals">
    <div class="silvershop-ui-totals__row"><dt><%t SilverShop\Model\Order.SubTotal "Sub-total" %></dt><dd>$Cart.SubTotal.Nice</dd></div>
    <% with $Cart %><% loop $Modifiers %><% if $ShowInTable %><% if not $IsShippingLeftOut %>
        <div class="silvershop-ui-totals__row $Classes"><dt>$TableTitle</dt><dd><% if $IsShippingPending %><%t SilverShop\Storefront.CartShippingLater "Calculated later" %><% else %>$TableValue.Nice<% end_if %></dd></div>
    <% end_if %><% end_if %><% end_loop %><% end_with %>
    <div class="silvershop-ui-totals__row silvershop-ui-totals__row--total">
        <dt><%t SilverShop\Model\Order.Total "Total" %></dt>
        <dd>$Cart.Total.Nice
            <% if $SilverShopCartPart.TaxNote == 'included' %><small><%t SilverShop\Storefront.VatIncluded "VAT included" %></small>
            <% else_if $SilverShopCartPart.TaxNote == 'excluded' %><small><%t SilverShop\Storefront.VatExcluded "VAT excluded" %></small><% end_if %></dd>
    </div>
</dl>
