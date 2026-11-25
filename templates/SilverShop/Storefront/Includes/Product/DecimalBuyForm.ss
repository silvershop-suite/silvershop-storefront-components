<%-- Decimal / "sold by measure" add-to-cart (silvershop-suite/decimal-quantity). A fractional number input
     with the product's step/min/max + its unit label, posting `quantitydecimal` to the module's server
     action — which validates/snaps it and derives the integer ceil mirror. No JS required. Scope: the
     product page (controller with Product failover). --%>
<form class="pdp__form pdp__form--decimal js-add-to-cart" method="post" action="$DecimalAddLink" data-silvershop-cart-add="$Title.ATT">
    <div class="pdp__actions">
        <div class="qty qty--decimal" role="group" aria-label="<%t SilverShop\Generic.Quantity "Quantity" %>">
            <input class="qty__input" type="number" name="quantitydecimal"
                   value="$DecimalQuantityDefault" min="$DecimalQuantityMin" step="$DecimalQuantityStep"
                   <% if $DecimalQuantityMax %>max="$DecimalQuantityMax"<% end_if %>
                   inputmode="decimal" aria-label="<%t SilverShop\Generic.Quantity "Quantity" %>">
            <% if $DecimalQuantityUnit %><span class="qty__unit">$DecimalQuantityUnit</span><% end_if %>
        </div>
        <button class="btn btn--lg" type="submit"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg> <%t SilverShop\Page\Product.AddToCart "Add to Cart" %></button>
    </div>
</form>
