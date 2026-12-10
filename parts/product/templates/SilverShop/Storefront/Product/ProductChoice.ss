<%-- One option (size, colour, the date of a course): buttons, or a list when there are many values. The line under it says what is wrong, after the
     server or the script refused the form. Scope: a ProductChoiceField. --%>
<% if $IsList %>
    <div class="silvershop-product-choice" id="$HolderID" data-silvershop-product-choice>
        <label class="silvershop-product-choice__title" for="$ID">$Title</label>
        <span class="silvershop-ui-select">
            <select class="silvershop-ui-input silvershop-ui-select__input" name="$Name" id="$ID" required<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_error"<% end_if %>>
                <option value="">$CustomValidationMessage</option>
                <% loop $Choices %><option value="$Value"<% if $IsChosen %> selected<% end_if %>>$Title<% if $Note %> &ndash; $Note<% end_if %></option><% end_loop %>
            </select>
            <% include SilverShop/Storefront/Icon Name='chevron-down' %>
        </span>
        <p class="silvershop-ui-error" id="{$ID}_error" data-silvershop-product-choice-error<% if not $Message %> hidden<% end_if %>><% if $Message %>$Message<% else %>$CustomValidationMessage<% end_if %></p>
    </div>
<% else %>
    <fieldset class="silvershop-product-choice<% if $IsDate %> silvershop-product-choice--dates<% end_if %>" id="$HolderID" role="radiogroup" aria-required="true"<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_error"<% end_if %> data-silvershop-product-choice>
        <legend class="silvershop-product-choice__title">$Title</legend>
        <div class="silvershop-ui-chips" id="$ID">
            <% loop $Choices %>
                <label class="silvershop-ui-chip<% if $IsSoldOut %> silvershop-ui-chip--off<% end_if %>">
                    <input class="silvershop-ui-chip__input" type="radio" name="$Up.Name" id="$ID" value="$Value" required<% if $IsChosen %> checked<% end_if %>>
                    <span class="silvershop-ui-chip__name"><% if $Swatch %><% include SilverShop/Storefront/Swatch Colour=$Swatch %><% end_if %>$Title</span>
                    <% if $Note %><span class="silvershop-ui-chip__note">$Note</span><% end_if %>
                </label>
            <% end_loop %>
        </div>
        <p class="silvershop-ui-error" id="{$ID}_error" data-silvershop-product-choice-error<% if not $Message %> hidden<% end_if %>><% if $Message %>$Message<% else %>$CustomValidationMessage<% end_if %></p>
    </fieldset>
<% end_if %>
