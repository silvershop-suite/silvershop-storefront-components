<%-- A field of the details form: label, field, what is wrong with it and its hint, both read out with the field.
     Scope: the field. --%>
<div class="silvershop-account-field" id="$HolderID">
    <label for="$ID">$Title</label>
    $Field
    <% if $Message %><p class="silvershop-ui-error" id="{$ID}_error">$Message</p><% end_if %>
    <% if $Description %><p class="silvershop-ui-hint" id="{$ID}_hint">$Description</p><% end_if %>
</div>
