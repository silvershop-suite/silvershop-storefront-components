<%-- PDP descriptive colours (soft-dep: silvershop/colors). These are the product's
     Colours tags (what the product *is*), shown as an informational swatch row — not
     the purchasable variation selector. Suppressed on products that HAVE a colour
     variation (`$ColorSwatchJSON`), where the buy-box's swatch picker already shows the
     selectable colours — avoids two colour rows. Renders nothing without the module or
     colours. Scope: a product. --%>
<% if $ModuleExists('silvershop-suite/colors') && $Colours && not $ColorSwatchJSON %>
    <div class="product-colors">
        <p class="product-colors__label"><%t SilverShop\Storefront.Colours "Colours" %></p>
        <div class="product-colors__list">
            <% loop $Colours %>
                <% if $Swatch %>
                    <span class="product-colors__item" style="--swatch: $Swatch" title="$Title.ATT"><span class="product-colors__swatch"></span><span class="visually-hidden">$Title.XML</span></span>
                <% end_if %>
            <% end_loop %>
        </div>
    </div>
<% end_if %>
