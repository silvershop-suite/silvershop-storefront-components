<%-- A field of another module with one input (engraving, the amount of a gift voucher): label, field, what is wrong with it and
     its hint. Scope: the field. --%>
<div class="silvershop-product-field" id="$HolderID">
    <label for="$ID">$Title</label>
    $Field
    <% if $Message %><p class="silvershop-ui-error" id="{$ID}_error">$Message</p><% end_if %>
    <% if $Description || $RightTitle %><p class="silvershop-ui-hint" id="{$ID}_hint">$Description $RightTitle</p><% end_if %>
</div>
