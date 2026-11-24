<%-- Core's cart form (SilverShop\Forms\CartForm), without the site's form templates. The update button is for
     visitors without a script; it stays in the form so Enter keeps working. Scope: the form. --%>
<form $AttributesHTML>
    <% if $Message %><p class="silvershop-ui-message silvershop-ui-message--$MessageType.ATT" role="status">$Message</p><% end_if %>
    <% loop $HiddenFields %>$Field<% end_loop %>
    <% loop $VisibleFields %>$Field<% end_loop %>
    <div class="silvershop-cart-form__actions" data-silvershop-cart-update>
        <button class="silvershop-ui-button" type="submit" name="action_updatecart" value="1"><%t SilverShop\Forms\CartForm.UpdateCart "Update Cart" %></button>
    </div>
</form>
