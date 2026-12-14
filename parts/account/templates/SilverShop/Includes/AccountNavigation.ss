<%-- Core's account menu, used by a module's own account page outside the part's frame: the part's menu instead.
     Scope: the account page. --%>
<% if $SilverShopAccount %><% with $SilverShopAccount %><% include SilverShop/Storefront/Account/AccountMenu %><% end_with %><% end_if %>
