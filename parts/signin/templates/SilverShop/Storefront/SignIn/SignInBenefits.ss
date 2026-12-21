<%-- What an account is good for. The last line only with the modules it is about. --%>
<ul class="silvershop-signin-benefits">
    <li><% include SilverShop/Storefront/Icon Name='check-circle' %><span><strong><%t SilverShop\Storefront.AuthBenefit1Title "Faster checkout" %></strong> &mdash; <%t SilverShop\Storefront.AuthBenefit1 "saved addresses and preferences." %></span></li>
    <li><% include SilverShop/Storefront/Icon Name='check-circle' %><span><strong><%t SilverShop\Storefront.AuthBenefit2Title "Order tracking" %></strong> &mdash; <%t SilverShop\Storefront.AuthBenefit2 "the status and details of every order." %></span></li>
    <% if $ModuleExists('silvershop-suite/wishlist') || $ModuleExists('silvershop-suite/stock-alerts') %>
    <li><% include SilverShop/Storefront/Icon Name='check-circle' %><span><strong><%t SilverShop\Storefront.AuthBenefit3Title "Wishlist &amp; alerts" %></strong> &mdash; <%t SilverShop\Storefront.AuthBenefit3 "back-in-stock and price-drop emails." %></span></li>
    <% end_if %>
</ul>
