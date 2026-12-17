<%-- A required password field with a button to show what is typed (only with script). Scope: the field; arguments: ID, Name,
     Autocomplete, IsNew for a new password, which has its strength below it (PasswordStrength.ss), and IsRepeat for the field
     to type it again: the error of both stands under the first, with the ID in FirstID. --%>
<div class="silvershop-signin-field__control silvershop-signin-field__control--action">
    <input class="silvershop-ui-input" id="$ID" type="password" name="$Name" autocomplete="$Autocomplete" required<% if $Message %> aria-invalid="true"<% end_if %><% if $Message || $IsNew %> aria-describedby="<% if $Message %><% if $IsRepeat %>{$FirstID}_error<% else %>{$ID}_error<% end_if %><% end_if %><% if $IsNew %> {$ID}_strength {$ID}_rules<% end_if %>"<% end_if %>>
    <button class="silvershop-signin-field__toggle" type="button" aria-pressed="false" aria-label="<%t SilverShop\Storefront.AuthShowPassword "Show password" %>" aria-controls="$ID" data-silvershop-signin-toggle hidden><% include SilverShop/Storefront/Icon Name='eye' %><% include SilverShop/Storefront/Icon Name='eye-off' %></button>
</div>
<% if not $IsRepeat %><% include SilverShop/Storefront/SignIn/SignInError ID=$ID %><% end_if %>
