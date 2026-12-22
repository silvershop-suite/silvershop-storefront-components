<%-- Totals and the way to the checkout. Scope: the cart page. --%>
<div class="silvershop-cart-summary">
    <h2 class="silvershop-cart-summary__title" id="silvershop-cart-summary-title"><%t SilverShop\Storefront.OrderSummary "Order summary" %></h2>
    <dl class="silvershop-ui-totals">
        <div class="silvershop-ui-totals__row"><dt><%t SilverShop\Model\Order.SubTotal "Sub-total" %></dt><dd>$Cart.SubTotal.Nice</dd></div>
        <% with $Cart %><% loop $Modifiers %><% if $ShowInTable %><% if not $IsShippingLeftOut %>
            <div class="silvershop-ui-totals__row $Classes">
                <dt><% if $Link %><a href="$Link">$TableTitle</a><% else %>$TableTitle<% end_if %><% if $CanRemove %> <a class="silvershop-ui-link" href="$removeLink"><%t SilverShop\Generic.Remove "Remove" %><span class="silvershop-ui-hidden-text"> $TableTitle</span></a><% end_if %></dt>
                <dd><% if $IsShippingPending %><%t SilverShop\Storefront.CartShippingLater "Calculated later" %><% else %>$TableValue.Nice<% end_if %></dd>
                <% if $Form %><div class="silvershop-ui-totals__form">$Form</div><% end_if %>
            </div>
        <% end_if %><% end_if %><% end_loop %><% end_with %>
        <div class="silvershop-ui-totals__row silvershop-ui-totals__row--total">
            <dt><%t SilverShop\Model\Order.Total "Total" %></dt>
            <dd>$Cart.GrandTotal.Nice
                <% if $SilverShopCartPart.TaxNote == 'included' %><small><%t SilverShop\Storefront.VatIncluded "VAT included" %></small>
                <% else_if $SilverShopCartPart.TaxNote == 'excluded' %><small><%t SilverShop\Storefront.VatExcluded "VAT excluded" %></small><% end_if %></dd>
        </div>
    </dl>
    <% if $CartSavings %><p class="silvershop-cart-summary__savings"><%t SilverShop\Storefront.YouSave "You save {amount} on this order" amount=$CartSavings.Nice %></p><% end_if %>
    <% include SilverShop/Storefront/Cart/CartCoupon %>
    <% if $CheckoutLink %><a class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block" href="$CheckoutLink"><%t SilverShop\Cart\ShoppingCart.ProceedToCheckout "Proceed to Checkout" %></a><% end_if %>
    <% include SilverShop/Storefront/Cart/CartSummaryExtra %>
</div>
