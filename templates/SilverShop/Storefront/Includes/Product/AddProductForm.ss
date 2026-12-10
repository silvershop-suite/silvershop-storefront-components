<%-- Core's AddProductForm (and the forms that extend it) for the BuyBox and QuickView includes, which ask for this
     template by name: on core's own path (SilverShop/Forms/AddProductForm) every site with this module would get it,
     also without its icons and styles. Renders the design's buy-box controls:
     any variation dropdowns, a quantity stepper around core's Quantity field, and
     the Add-to-cart submit. The <form> carries `js-add-to-cart pdp__form` (added by
     StorefrontProductFormExtension::updateForm) so the sibling side-cart can
     AJAX-intercept it; with no JS it is a plain POST that lands on the cart. --%>
<% if $IncludeFormTag %><form $AttributesHTML><% end_if %>
    <% if $Message %>
        <p class="pdp__form-message message $MessageType">$Message</p>
    <% end_if %>

    <div class="pdp__form-fields">
        <% loop $Fields %>
            <% if $Name != 'Quantity' %>$FieldHolder<% end_if %>
        <% end_loop %>
        <%-- Colour-variation swatch map (silvershop-suite/colors): AttributeValue id => hex. shop.js reads it
             and enhances the matching Colour <select> into clickable swatches (progressive enhancement; the
             <select> stays as the no-JS / screen-reader control). Absent on products without colour swatches. --%>
        <% if $ModuleExists('silvershop-suite/colors') && $Controller.ColorSwatchJSON %>
            <template class="js-colour-swatches" data-colour-swatches="$Controller.ColorSwatchJSON.ATT"></template>
        <% end_if %>
    </div>

    <div class="pdp__actions">
        <div class="qty" role="group" aria-label="<%t SilverShop\Generic.Quantity "Quantity" %>">
            <button class="qty__btn" type="button" data-step="-1" aria-label="<%t SilverShop\Storefront.QtyDecrease "Decrease quantity" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-minus"/></svg></button>
            <% with $Fields.dataFieldByName('Quantity') %>$Field<% end_with %>
            <button class="qty__btn" type="button" data-step="1" aria-label="<%t SilverShop\Storefront.QtyIncrease "Increase quantity" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-plus"/></svg></button>
        </div>
        <button class="btn btn--lg" type="submit" name="action_addtocart"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg> <%t SilverShop\Page\Product.AddToCart "Add to Cart" %></button>
        <%-- $Controller (not $Top) is the ProductController here: this template renders in the Form's
             scope, so $Top is the Form. $Controller reaches the page controller's wishlist accessors. --%>
        <% if $Controller.StorefrontHasWishlist || $ModuleExists('silvershop/comparison') %>
            <%-- Icon actions beside Add to Cart: wishlist heart + compare, same square framing (compare is
                 icon-only). Both no-JS safe — the heart submits via formaction to the wishlist endpoint
                 (formnovalidate skips the buy-box's required fields); compare is a plain link to the module's
                 add/remove action — and both are enhanced in place by wishlist.js / compare.js. $Controller
                 (not $Top) is the ProductController; $Top is the Form here. --%>
            <div class="pdp__icon-actions">
                <% if $Controller.StorefrontHasWishlist %>
                    <input type="hidden" name="ProductID" value="$Controller.ID">
                    <button class="btn btn--secondary btn--lg btn--wish" type="submit" formaction="$Controller.WishlistToggleLink" formmethod="post" formnovalidate data-wishlist data-product-id="$Controller.ID" aria-pressed="<% if $Controller.InWishlist %>true<% else %>false<% end_if %>" aria-label="<%t SilverShop\Storefront.SaveToWishlist "Save to wishlist" %>" data-label-added="<%t SilverShop\Storefront.AddedToWishlist "Added to wishlist" %>" data-label-removed="<%t SilverShop\Storefront.RemovedFromWishlist "Removed from wishlist" %>" data-label-error="<%t SilverShop\Storefront.WishlistError "Could not update your wishlist" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-heart"/></svg></button>
                <% end_if %>
                <% if $ModuleExists('silvershop/comparison') %>
                    <a class="btn btn--secondary btn--lg btn--compare" href="$Controller.CompareLink" data-compare-toggle data-product="$Controller.ID" data-title="$Controller.Title.ATT" data-href="$Controller.Link"<% if $Controller.Image %> data-img="$Controller.Image.Fill(96,96).URL"<% end_if %> data-action="<% if $Controller.Variations %>options<% else %>add<% end_if %>" data-add-url="$Controller.CompareAddLink" data-remove-url="$Controller.CompareRemoveLink" aria-pressed="<% if $Controller.isCompared %>true<% else %>false<% end_if %>" aria-label="<%t SilverShop\Storefront.AddToCompare "Add to compare" %>" data-label-add="<%t SilverShop\Storefront.AddToCompare "Add to compare" %>" data-label-remove="<%t SilverShop\Storefront.RemoveFromCompare "Remove from compare" %>"><svg class="icon" data-ic="off" aria-hidden="true" focusable="false"><use href="#i-compare"/></svg><svg class="icon" data-ic="on" aria-hidden="true" focusable="false"><use href="#i-check"/></svg></a>
                <% end_if %>
            </div>
        <% end_if %>
    </div>
<% if $IncludeFormTag %></form><% end_if %>
