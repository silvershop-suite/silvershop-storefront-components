<%-- A field of another module to choose from: one (the dates of a delivery) or more (the contents of a bundle). The line under
     it says what is wrong, after the server or the script refused the form. Scope: the field. --%>
<fieldset class="silvershop-product-options" id="$HolderID" aria-describedby="<% if $Message %>{$ID}_error <% end_if %>{$ID}_hint"<% if $Message %> aria-invalid="true"<% end_if %> data-silvershop-product-options<% if $getAttribute('data-silvershop-product-minimum') %> data-silvershop-product-minimum="$getAttribute('data-silvershop-product-minimum')"<% end_if %><% if $getAttribute('data-silvershop-product-maximum') %> data-silvershop-product-maximum="$getAttribute('data-silvershop-product-maximum')"<% end_if %>>
    <legend class="silvershop-product-choice__title">$Title</legend>
    <p class="silvershop-ui-hint silvershop-product-options__hint" id="{$ID}_hint"<% if not $Description && not $RightTitle %> hidden<% end_if %>>$Description $RightTitle</p>
    $Field
    <p class="silvershop-ui-error" id="{$ID}_error" data-silvershop-product-choice-error<% if not $Message %> hidden<% end_if %>><% if $Message %>$Message<% else %>$CustomValidationMessage<% end_if %></p>
</fieldset>
