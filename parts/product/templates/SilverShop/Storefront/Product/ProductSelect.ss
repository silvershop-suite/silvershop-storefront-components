<%-- A list to choose one from. Scope: a DropdownField, with Options. --%>
<span class="silvershop-ui-select">
    <select class="silvershop-ui-input silvershop-ui-select__input"<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_error"<% end_if %> $getAttributesHTML('class')><% loop $Options %><option value="$Value.ATT"<% if $Selected %> selected<% end_if %><% if $Disabled %> disabled<% end_if %>>$Title</option><% end_loop %></select>
    <% include SilverShop/Storefront/Icon Name='chevron-down' %>
</span>
