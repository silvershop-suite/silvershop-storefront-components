<%-- An option list as cards (shipping or payment method): a fieldset with its title as legend. Scope: the field. --%>
<fieldset class="silvershop-checkout-options" id="$HolderID"<% if $Description %> aria-describedby="{$ID}_description"<% end_if %>>
    <% if $Title %><legend class="silvershop-checkout-options__legend">$Title</legend><% end_if %>
    <% if $Description %><p class="silvershop-checkout-options__description" id="{$ID}_description">$Description</p><% end_if %>
    $Field
    <% if $Message %><p class="silvershop-ui-message silvershop-ui-message--bad">$Message</p><% end_if %>
</fieldset>
