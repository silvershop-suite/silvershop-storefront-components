<%-- What was just done ("The address has been removed"), read out once. Scope: $SilverShopAccount or $SilverShopOrder. --%>
<% if $Message %><% with $Message %>
    <p class="silvershop-ui-message silvershop-ui-message--$Tone silvershop-account__message" role="<% if $Tone == 'bad' %>alert<% else %>status<% end_if %>">$Text</p>
<% end_with %><% end_if %>
