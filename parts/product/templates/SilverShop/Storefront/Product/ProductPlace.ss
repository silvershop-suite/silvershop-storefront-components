<%-- The blocks of modules and the site in one place of the page (ProductPart.blocks); nothing at all without any. Argument:
     Place. Scope: the product page. --%>
<% if $SilverShopProductBlocks($Place) %>
    <div class="silvershop-product-place silvershop-product-place--$Place">
        <% loop $SilverShopProductBlocks($Place) %>$HTML<% end_loop %>
    </div>
<% end_if %>
