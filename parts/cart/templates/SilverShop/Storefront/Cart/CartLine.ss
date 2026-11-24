<%-- One line, for the cart page (InForm=true) and the side cart. Scope: an order item. --%>
<div class="silvershop-cart-line__media">
    <% if $Image.exists %>
        <a href="$Link" tabindex="-1" aria-hidden="true"><img src="$Image.Fill(192,192).URL" alt="" width="96" height="96" loading="lazy"></a>
    <% else %>
        <span class="silvershop-cart-line__placeholder"><% include SilverShop/Storefront/Icon Name='box' %></span>
    <% end_if %>
</div>
<div class="silvershop-cart-line__body">
    <p class="silvershop-cart-line__title"><% if $Link %><a href="$Link">$TableTitle</a><% else %>$TableTitle<% end_if %></p>
    <% if $SubTitle %><p class="silvershop-cart-line__subtitle">$SubTitle</p><% end_if %>
    <% if $IsDecimalLine %><p class="silvershop-cart-line__unit">$UnitPrice.Nice<% if $DecimalQuantityUnit %> / $DecimalQuantityUnit<% end_if %></p>
    <% else_if $Quantity > 1 %><p class="silvershop-cart-line__unit"><%t SilverShop\Storefront.CartUnitPrice "{price} each" price=$UnitPrice.Nice %></p><% end_if %>
    <% if $ModuleExists('silvershop-suite/personalisation') %><% include SilverShop/Personalisation/Includes/PersonalisationLineSummary %><% end_if %>
    <% if $InForm %>
        <% if $SilverShopCartPart.ShowVariationField && $VariationField %><div class="silvershop-cart-line__field"><label for="$VariationField.ID">$VariationField.Title</label>$VariationField.Field</div><% end_if %>
        <% if $SilverShopCartPart.ShowCommentField && $CommentField %><div class="silvershop-cart-line__field"><label for="$CommentField.ID">$CommentField.Title</label>$CommentField.Field</div><% end_if %>
    <% end_if %>
</div>
<p class="silvershop-cart-line__total">$Total.Nice</p>
<div class="silvershop-cart-line__controls">
    <% include SilverShop/Storefront/Cart/CartQuantity InForm=$InForm %>
    <a class="silvershop-ui-link silvershop-cart-line__remove" href="$removeAllLink" data-silvershop-cart-remove data-silvershop-cart-key="remove-$ID"><% include SilverShop/Storefront/Icon Name='trash' %> <%t SilverShop\Generic.Remove "Remove" %><span class="silvershop-ui-hidden-text"> $TableTitle</span></a>
</div>
