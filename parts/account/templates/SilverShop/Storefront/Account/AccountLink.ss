<%-- Account icon for the site's own header: <% include SilverShop/Storefront/Account/AccountLink %>. A visitor who isn't
     signed in comes on the sign-in page first. Nothing without an account page. Scope: any page. --%>
<% if $SilverShopAccountLink %><a class="silvershop-ui silvershop-ui-header-link" href="$SilverShopAccountLink"><% include SilverShop/Storefront/Icon Name='user' %><span class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.Account "Account" %></span></a><% end_if %>
