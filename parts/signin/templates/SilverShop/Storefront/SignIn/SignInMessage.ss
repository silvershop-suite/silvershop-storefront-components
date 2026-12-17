<%-- A message above a form. Arguments: Text, Type (good, bad, error, warning; otherwise neutral) and IsFocused: the script moves
     the focus to it. --%>
<% if $Text %>
<div class="silvershop-ui-message <% if $Type == 'good' %>silvershop-ui-message--good<% else_if $Type == 'warning' %>silvershop-ui-message--warning<% else_if $Type == 'bad' || $Type == 'error' || $Type == 'required' %>silvershop-ui-message--bad<% end_if %> silvershop-signin-message" role="<% if $Type == 'bad' || $Type == 'error' || $Type == 'required' %>alert<% else %>status<% end_if %>"<% if $IsFocused %> tabindex="-1" data-silvershop-signin-message<% end_if %>>
    <% if $Type == 'good' %><% include SilverShop/Storefront/Icon Name='check-circle' %><% else_if $Type == 'warning' %><% include SilverShop/Storefront/Icon Name='clock' %><% else_if $Type == 'bad' || $Type == 'error' || $Type == 'required' %><% include SilverShop/Storefront/Icon Name='warning' %><% else %><% include SilverShop/Storefront/Icon Name='info' %><% end_if %>
    <div class="silvershop-signin-message__text">$Text</div>
</div>
<% end_if %>
