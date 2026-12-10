<%-- The choices of ProductOptions. Scope: the field, with Options. --%>
<div class="silvershop-product-options__list" id="$ID">
    <% loop $Options %>
        <label class="silvershop-product-option<% if $isDisabled %> silvershop-product-option--off<% end_if %>">
            <input class="silvershop-product-option__input" type="<% if $Up.SchemaDataType == 'MultiSelect' %>checkbox<% else %>radio<% end_if %>" name="$Name" id="$ID" value="$Value.ATT"<% if $isChecked %> checked<% end_if %><% if $isDisabled %> disabled<% end_if %><% if $Up.Required && $Up.SchemaDataType != 'MultiSelect' %> required<% end_if %>>
            <span class="silvershop-product-option__name">$Title</span>
        </label>
    <% end_loop %>
</div>
