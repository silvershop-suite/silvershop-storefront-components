<%-- The blocks of modules and the site in one place of the account (AccountPart.blocks). Scope: $SilverShopAccount, with
     $Place. --%>
<% if $Blocks($Place) %>
    <div class="silvershop-account-place silvershop-account-place--$Place"><% loop $Blocks($Place) %>$HTML<% end_loop %></div>
<% end_if %>
