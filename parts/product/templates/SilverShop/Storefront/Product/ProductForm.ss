<%-- Core's product form: the options, the fields of other modules, then the quantity and the button. The script shows one of
     the two lines under the button in its place when the chosen variation can't be bought. Scope: the form. --%>
<form $AttributesHTML>
    <% if $Message %>
        <% if $MessageType == 'good' %><p class="silvershop-ui-message silvershop-ui-message--good" role="status">$Message<% if $Controller.CartLink %> <a class="silvershop-ui-link" href="$Controller.CartLink"><%t SilverShop\Storefront.ViewCart "View cart" %></a><% end_if %></p>
        <% else %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$Message</p><% end_if %>
    <% end_if %>
    <% loop $SilverShopProductChoices %>$FieldHolder<% end_loop %>
    <% if $SilverShopProductFields %>
        <div class="silvershop-ui-fields silvershop-product-form__fields">
            <% loop $SilverShopProductFields %>$FieldHolder<% end_loop %>
        </div>
    <% end_if %>
    <div class="silvershop-product-form__buy" data-silvershop-product-buy>
        <% with $Fields.dataFieldByName('Quantity') %><% include SilverShop/Storefront/Product/ProductQuantity %><% end_with %>
        <% loop $Actions %>
            <% if $Name == 'action_addtocart' %><button class="silvershop-ui-button silvershop-ui-button--primary silvershop-product-form__submit" type="submit" name="$Name" id="$ID" value="1"><%t SilverShop\Storefront.AddToCart "Add to cart" %></button><% else %>$Field<% end_if %>
        <% end_loop %>
        <% with $Fields.dataFieldByName('Quantity') %><% if $Message %><p class="silvershop-ui-error silvershop-product-form__error" id="{$ID}_error">$Message</p><% end_if %><% if $Description %><p class="silvershop-ui-hint silvershop-product-form__error" id="{$ID}_hint">$Description</p><% end_if %><% end_with %>
    </div>
    <% if $SilverShopProductChoices %>
        <p class="silvershop-product-availability" data-silvershop-product-unavailable="soldOut" hidden><%t SilverShop\Storefront.ProductChoiceSoldOut "This choice is sold out" %></p>
        <p class="silvershop-product-availability" data-silvershop-product-unavailable="missing" hidden><%t SilverShop\Storefront.ProductChoiceMissing "This combination doesn't exist" %></p>
    <% end_if %>
    <p class="silvershop-ui-hidden-text" role="status" data-silvershop-product-status></p>
    <% loop $HiddenFields %>$Field<% end_loop %>
</form>
