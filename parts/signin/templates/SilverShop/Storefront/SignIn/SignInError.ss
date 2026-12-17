<%-- What is wrong with a field. Scope: the field; argument: ID. --%>
<% if $Message %><p class="silvershop-ui-error silvershop-signin-field__error" id="{$ID}_error"><% include SilverShop/Storefront/Icon Name='x-circle' %> <span>$Message</span></p><% end_if %>
