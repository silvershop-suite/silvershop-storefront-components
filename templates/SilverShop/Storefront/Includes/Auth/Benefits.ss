<%-- New-customer benefits list on the register page. The storefront theme ships its own copy, which wins under that theme. --%>
<ul class="auth-benefits">
    <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg><span><strong><%t SilverShop\Storefront.AuthBenefit1Title 'Faster checkout' %></strong> &mdash; <%t SilverShop\Storefront.AuthBenefit1 'saved addresses and preferences.' %></span></li>
    <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg><span><strong><%t SilverShop\Storefront.AuthBenefit2Title 'Order tracking' %></strong> &mdash; <%t SilverShop\Storefront.AuthBenefit2 'status, invoices and easy returns.' %></span></li>
    <% if $ModuleExists('silvershop-suite/wishlist') || $ModuleExists('silvershop-suite/stock-alerts') %>
    <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg><span><strong><%t SilverShop\Storefront.AuthBenefit3Title 'Wishlist &amp; alerts' %></strong> &mdash; <%t SilverShop\Storefront.AuthBenefit3 'back-in-stock and price-drop emails.' %></span></li>
    <% end_if %>
</ul>
