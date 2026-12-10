<%-- One line under the button, for the blocks made-to-order, low-stock, pickup-only and digital. What depends on the chosen
     variation is changed or hidden by the script. Argument: BlockName. Scope: the product page. --%>
<% if $SilverShopProductFact($BlockName) %><% with $SilverShopProductFact($BlockName) %>
    <p class="silvershop-product-fact silvershop-product-fact--$Type"<% if $DependsOnChoice %> data-silvershop-product-fact="$Type"<% if not $Text %> hidden<% end_if %><% end_if %>>
        <% if $Type == 'made-to-order' %><% include SilverShop/Storefront/Icon Name='clock' %>
        <% else_if $Type == 'pickup-only' %><% include SilverShop/Storefront/Icon Name='store' %>
        <% else_if $Type == 'digital' %><% include SilverShop/Storefront/Icon Name='download' %>
        <% else %><% include SilverShop/Storefront/Icon Name='box' %><% end_if %>
        <span data-silvershop-product-fact-text>$Text</span>
    </p>
<% end_with %><% end_if %>
