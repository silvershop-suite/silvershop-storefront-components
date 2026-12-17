<%-- The line of promises under the sign-in page: which ones is a setting (SignInPart.promises), as they must be true. --%>
<% if $SilverShopSignInPromises %><% with $SilverShopSignInPromises %>
<ul class="silvershop-signin-promises">
    <% if $encrypted %><li><% include SilverShop/Storefront/Icon Name='lock' %> <%t SilverShop\Storefront.AuthTrustEncrypted "Encrypted connection" %></li><% end_if %>
    <% if $privacy %><li><% include SilverShop/Storefront/Icon Name='shield' %> <%t SilverShop\Storefront.AuthTrustNoSell "We never sell your data" %></li><% end_if %>
    <% if $returns %><li><% include SilverShop/Storefront/Icon Name='refresh' %> <%t SilverShop\Storefront.AuthTrustReturns "30-day returns on every order" %></li><% end_if %>
    <% if $help %><li><% include SilverShop/Storefront/Icon Name='chat' %> <%t SilverShop\Storefront.AuthTrustHelp "Help when you need it" %></li><% end_if %>
</ul>
<% end_with %><% end_if %>
