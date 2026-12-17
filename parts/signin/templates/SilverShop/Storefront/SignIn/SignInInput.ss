<%-- A required text or email field, with its hint and what is wrong with it, both read out with the field. Scope: the field;
     arguments: Type, Autocomplete, Icon and HasHint (the hint under the email address of a new account). --%>
<div class="silvershop-signin-field__control<% if $Icon %> silvershop-signin-field__control--icon<% end_if %>">
    <% if $Icon %><% include SilverShop/Storefront/Icon Name=$Icon %><% end_if %>
    <input class="silvershop-ui-input" id="$ID" type="$Type" name="$Name" value="$Value.ATT" autocomplete="$Autocomplete"<% if $Type == 'email' %> inputmode="email" autocapitalize="off" spellcheck="false"<% end_if %> required<% if $Message %> aria-invalid="true"<% end_if %><% if $Message || $HasHint %> aria-describedby="<% if $Message %>{$ID}_error<% end_if %><% if $HasHint %> {$ID}_hint<% end_if %>"<% end_if %>>
</div>
<% if $HasHint %><p class="silvershop-ui-hint silvershop-signin-field__hint" id="{$ID}_hint"><%t SilverShop\Storefront.AuthEmailHint "You'll use it to sign in; we'll send order updates there." %></p><% end_if %>
<% include SilverShop/Storefront/SignIn/SignInError ID=$ID %>
