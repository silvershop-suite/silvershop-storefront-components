<%-- "Sale" beside the price (silvershop/discounts). With variations the script hides it for one that isn't on sale. Scope: the
     product page. --%>
<% if $SilverShopProductFact('sale') %><% with $SilverShopProductFact('sale') %>
    <p class="silvershop-ui-badge silvershop-ui-badge--sale"<% if $DependsOnChoice %> data-silvershop-product-fact="$Type"<% if not $Text %> hidden<% end_if %><% end_if %>>$Text</p>
<% end_with %><% end_if %>
