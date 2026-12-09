<%-- The options as cards; the title may hold a price and description (silvershop/shipping). Scope: the field. --%>
<div class="silvershop-checkout-options__list" id="$ID">
    <% loop $Options %>
        <label class="silvershop-checkout-option">
            <input class="silvershop-checkout-option__input" type="radio" name="$Name" id="$ID" value="$Value.ATT"<% if $isChecked %> checked<% end_if %><% if $isDisabled %> disabled<% end_if %><% if $Up.Required %> required<% end_if %>>
            <span class="silvershop-checkout-option__body">$Title</span>
        </label>
    <% end_loop %>
</div>
